<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ChangeAnalyticsEventProposalStatus;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('analytics_update_event_proposal_status')]
#[Description('Moves GA4 event proposals (1–20) to a new status, all or nothing, with a note, and logs each change in their history. Allowed: proposed → approved or dismissed; approved → applied (built in the code and live on production) or dismissed. approved and applied need user_confirmed true: send it ONLY after you showed the user exactly these proposals and the user said yes in chat. Refused as invalid_transition or confirmation_required, with nothing changed. A proposal that already has the status is left as it is.')]
#[IsIdempotent]
final class AnalyticsUpdateEventProposalStatus extends SeoTool
{
    public function handle(Request $request, ChangeAnalyticsEventProposalStatus $change): Response|ResponseFactory
    {
        $input = $request->validate([
            'proposal_ids' => ['required', 'array', 'min:1'],
            'proposal_ids.*' => ['integer', 'distinct'],
            'status' => ['required', 'string', Rule::enum(MarketingSuggestionStatus::class), Rule::notIn([MarketingSuggestionStatus::Proposed->value])],
            'note' => ['required', 'string', 'max:1000'],
            'user_confirmed' => ['sometimes', 'boolean'],
        ]);

        try {
            $proposals = $change(
                array_values(array_map('intval', $input['proposal_ids'])),
                MarketingSuggestionStatus::from($input['status']),
                trim($input['note']),
                'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'),
                userConfirmed: (bool) ($input['user_confirmed'] ?? false),
            );
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        }

        return $this->answer(['proposals' => array_map(fn (AnalyticsEventProposal $proposal): array => MarketingFacts::analyticsEvent($proposal), $proposals)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'proposal_ids' => $schema->array()->max(ChangeAnalyticsEventProposalStatus::MAX_ITEMS)->items($schema->integer())->required(),
            'status' => $schema->string()->enum(['approved', 'applied', 'dismissed'])->required(),
            'note' => $schema->string()->description('Why, in the user\'s words where they gave them.')->required(),
            'user_confirmed' => $schema->boolean()->description('true only after the user said yes in chat to exactly these proposals; required for approved and applied.'),
        ];
    }
}
