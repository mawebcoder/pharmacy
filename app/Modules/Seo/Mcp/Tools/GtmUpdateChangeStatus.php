<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ChangeGtmChangeStatus;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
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

#[Name('gtm_update_change_status')]
#[Description('Approves or dismisses staged Google Tag Manager changes (1–20), all or nothing, with a note, logged in their history. Approving sends nothing to GTM (gtm_apply_changes does). approved needs user_confirmed true: send it ONLY after you showed the user exactly these changes and the user said yes in chat. Refused as invalid_transition or confirmation_required, with nothing changed.')]
#[IsIdempotent]
final class GtmUpdateChangeStatus extends SeoTool
{
    public function handle(Request $request, ChangeGtmChangeStatus $change): Response|ResponseFactory
    {
        $input = $request->validate([
            'proposal_ids' => ['required', 'array', 'min:1'],
            'proposal_ids.*' => ['integer', 'distinct'],
            'status' => ['required', 'string', Rule::enum(MarketingSuggestionStatus::class), Rule::in([MarketingSuggestionStatus::Approved->value, MarketingSuggestionStatus::Dismissed->value])],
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

        return $this->answer(['proposals' => array_map(fn (GtmChangeProposal $proposal): array => MarketingFacts::gtmChange($proposal), $proposals)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'proposal_ids' => $schema->array()->max(ChangeGtmChangeStatus::MAX_ITEMS)->items($schema->integer())->required(),
            'status' => $schema->string()->enum(['approved', 'dismissed'])->required(),
            'note' => $schema->string()->description('Why, in the user\'s words where they gave them.')->required(),
            'user_confirmed' => $schema->boolean()->description('true only after the user said yes in chat to exactly these proposals; required for approved.'),
        ];
    }
}
