<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ApplyGtmChanges;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\GtmChangeProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('gtm_apply_changes')]
#[Description('CHANGES Google Tag Manager: creates staged changes (1–40, proposed or approved) in the workspace of container GTM-MSTTDHZP, built-in variables, variables, triggers, then tags, keeps each GTM id and marks them applied. Call it ONLY after you showed the user exactly these changes and the user said yes in chat to applying them, with user_confirmed true. It does not publish: visitors see nothing until gtm_publish. It stops at the first change GTM refuses and says which; the ones before it stay applied.')]
#[IsDestructive]
final class GtmApplyChanges extends SeoTool
{
    public function handle(Request $request, ApplyGtmChanges $apply): Response|ResponseFactory
    {
        $input = $request->validate([
            'proposal_ids' => ['required', 'array', 'min:1'],
            'proposal_ids.*' => ['integer', 'distinct'],
            'note' => ['required', 'string', 'max:1000'],
            'user_confirmed' => ['required', 'boolean'],
        ]);

        try {
            $result = $apply(array_values(array_map('intval', $input['proposal_ids'])), trim($input['note']), 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'), userConfirmed: (bool) $input['user_confirmed']);
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        }

        return $this->answer([
            'applied' => array_map(fn (GtmChangeProposal $proposal): array => MarketingFacts::gtmChange($proposal), $result['applied']),
            'failed' => $result['failed'],
            'next' => 'Ask the user to check the workspace in GTM Preview, then, after their yes, gtm_publish.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'proposal_ids' => $schema->array()->max(ApplyGtmChanges::MAX_ITEMS)->items($schema->integer())->required(),
            'note' => $schema->string()->description('The user\'s words confirming it.')->required(),
            'user_confirmed' => $schema->boolean()->description('true only after the user said yes in chat to applying exactly these changes.')->required(),
        ];
    }
}
