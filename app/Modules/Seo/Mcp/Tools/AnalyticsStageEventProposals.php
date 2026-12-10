<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\StageAnalyticsEventProposals;
use App\Modules\Seo\Enums\AnalyticsEventStage;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\MarketingSuggestion;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('analytics_stage_event_proposals')]
#[Description('Stages GA4 events (1–40) proposed by a hutana-analytics-events run, all or nothing, each with status proposed, for «پیشنهاد رویدادها» in the marketing panel. Call it ONLY after the user said yes in chat to the suggested list. It changes nothing on the site: approved events are built in the code later. Each: event_name (GA4 name, snake_case), stage, trigger (Persian, the user action), source_file (repo path it fires from), target_path (site path), parameters ({name, value} pairs; no personal data), question (Persian, the business question it answers), evidence, is_key_event, priority 1 (first) to 3, effort. An event already proposed, approved or applied is refused (already_proposed). idempotency_key works as in marketing_save_analysis.')]
#[IsIdempotent]
final class AnalyticsStageEventProposals extends SeoTool
{
    public function handle(Request $request, StageAnalyticsEventProposals $stage): Response|ResponseFactory
    {
        $input = $request->validate([
            'analysis_id' => ['required', 'integer'],
            'idempotency_key' => ['required', 'string', 'between:8,100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.event_name' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/', 'distinct', 'not_regex:/^(google_|firebase_|ga_)/'],
            'items.*.stage' => ['required', 'string', Rule::enum(AnalyticsEventStage::class)],
            'items.*.trigger' => ['required', 'string', 'max:1000'],
            'items.*.source_file' => ['nullable', 'string', 'max:255', 'not_regex:/^\//'],
            'items.*.target_path' => ['nullable', 'string', 'max:255', 'starts_with:/'],
            'items.*.parameters' => ['present', 'array', 'max:25'],
            'items.*.parameters.*.name' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/'],
            'items.*.parameters.*.value' => ['required', 'string', 'max:300'],
            'items.*.question' => ['required', 'string', 'max:1000'],
            'items.*.evidence' => ['required', 'string', 'max:3000'],
            'items.*.is_key_event' => ['sometimes', 'boolean'],
            'items.*.priority' => ['required', 'integer', 'between:1,3'],
            'items.*.effort' => ['required', 'string', Rule::in(MarketingSuggestion::LEVELS)],
        ]);

        try {
            $staged = $stage((int) $input['analysis_id'], $input['idempotency_key'], $input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        }

        return $this->answer([
            'replayed' => $staged['replayed'],
            'analysis_id' => $staged['analysis']->getId(),
            'proposals' => array_map(fn (AnalyticsEventProposal $proposal): array => MarketingFacts::analyticsEvent($proposal), $staged['proposals']),
            'url' => url(MarketingFacts::ANALYTICS_EVENTS_PATH),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'analysis_id' => $schema->integer()->description('From marketing_save_analysis (skill hutana-analytics-events).')->required(),
            'idempotency_key' => $schema->string()->description('Unique per set, e.g. analytics-events-2026-12-10.')->required(),
            'items' => $schema->array()->max(StageAnalyticsEventProposals::MAX_ITEMS)->items($schema->object([
                'event_name' => $schema->string()->description('GA4 recommended name when one fits (add_to_cart), else snake_case, ≤ 40 characters.')->required(),
                'stage' => $schema->string()->enum(array_column(AnalyticsEventStage::cases(), 'value'))->required(),
                'trigger' => $schema->string()->description('In Persian: the user action that sends it.')->required(),
                'source_file' => $schema->string()->description('Repo path it fires from, e.g. app/Modules/Cart/Livewire/CartState.php.'),
                'target_path' => $schema->string()->description('A site path it fires on, e.g. /cart.'),
                'parameters' => $schema->array()->items($schema->object([
                    'name' => $schema->string()->required(),
                    'value' => $schema->string()->description('What it holds, e.g. «کد SKU».')->required(),
                ]))->required(),
                'question' => $schema->string()->description('In Persian: the business question it answers.')->required(),
                'evidence' => $schema->string()->description('In Persian: the run finding, figure or file behind it.')->required(),
                'is_key_event' => $schema->boolean()->description('true to mark it as a key event in GA4 (purchase).'),
                'priority' => $schema->integer()->description('1 first, 3 last.')->required(),
                'effort' => $schema->string()->enum(MarketingSuggestion::LEVELS)->required(),
            ]))->required(),
        ];
    }
}
