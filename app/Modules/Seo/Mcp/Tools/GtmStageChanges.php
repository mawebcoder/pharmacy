<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\StageGtmChanges;
use App\Modules\Seo\Enums\GtmChangeKind;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\GtmChangeProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('gtm_stage_changes')]
#[Description('Stages Google Tag Manager changes (1–40) from a hutana-tag-manager run, all or nothing, each proposed, for «تغییرات تگ منیجر». Nothing reaches GTM: gtm_apply_changes does, only after the user confirms. Call it ONLY after the user said yes in chat to the planned changes. Each: kind (built_in_variable, variable, trigger, tag), name (the GTM entity name, e.g. "CE - add_to_cart"), resource (the Tag Manager API v2 body without name and trigger ids: tag types googtag or gaawe, trigger type customEvent, variable type v, built-in variable type such as event), firing_triggers (tags only: trigger names, built in like "Initialization - All Pages" or in this set), reason and preview_check (Persian). Custom HTML and other types are refused; a name already proposed, approved or applied is refused. idempotency_key works as in marketing_save_analysis.')]
#[IsIdempotent]
final class GtmStageChanges extends SeoTool
{
    public function handle(Request $request, StageGtmChanges $stage): Response|ResponseFactory
    {
        $input = $request->validate([
            'analysis_id' => ['required', 'integer'],
            'idempotency_key' => ['required', 'string', 'between:8,100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kind' => ['required', 'string', Rule::enum(GtmChangeKind::class)],
            'items.*.name' => ['required', 'string', 'max:200'],
            'items.*.resource' => ['required', 'array'],
            'items.*.resource.type' => ['required', 'string', 'max:40'],
            'items.*.firing_triggers' => ['sometimes', 'array', 'max:10'],
            'items.*.firing_triggers.*' => ['string', 'max:200'],
            'items.*.reason' => ['required', 'string', 'max:2000'],
            'items.*.preview_check' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $staged = $stage((int) $input['analysis_id'], $input['idempotency_key'], $input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        }

        return $this->answer([
            'replayed' => $staged['replayed'],
            'analysis_id' => $staged['analysis']->getId(),
            'proposals' => array_map(fn (GtmChangeProposal $proposal): array => MarketingFacts::gtmChange($proposal), $staged['proposals']),
            'url' => url(MarketingFacts::GTM_CHANGES_PATH),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'analysis_id' => $schema->integer()->description('From marketing_save_analysis (skill hutana-tag-manager).')->required(),
            'idempotency_key' => $schema->string()->description('Unique per set, e.g. gtm-changes-2026-12-11.')->required(),
            'items' => $schema->array()->max(StageGtmChanges::MAX_ITEMS)->items($schema->object([
                'kind' => $schema->string()->enum(array_column(GtmChangeKind::cases(), 'value'))->required(),
                'name' => $schema->string()->required(),
                'resource' => $schema->object()->description('Tag Manager API v2 body: type and parameter (and customEventFilter for a trigger).')->required(),
                'firing_triggers' => $schema->array()->items($schema->string())->description('Tags only: the trigger names it fires on.'),
                'reason' => $schema->string()->description('In Persian: why.')->required(),
                'preview_check' => $schema->string()->description('In Persian: how to check it in GTM Preview.')->required(),
            ]))->required(),
        ];
    }
}
