<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ChangeMarketingSuggestionStatus;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\MarketingSuggestion;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('marketing_update_suggestion_status')]
#[Description('Moves marketing suggestions (1–20) to a new status, all or nothing, with a note, and logs each change. Bookkeeping only: it changes nothing on the site. Allowed: proposed → approved or dismissed; approved → applied (an admin made the change in the panel) or dismissed. approved and applied need user_confirmed true: send it ONLY after you showed the user exactly these suggestions and the user said yes in chat. Refused as invalid_transition or confirmation_required, with nothing changed. A suggestion that already has the status is left as it is.')]
#[IsIdempotent]
final class MarketingUpdateSuggestionStatus extends SeoTool
{
    public function handle(Request $request, ChangeMarketingSuggestionStatus $change): Response|ResponseFactory
    {
        $input = $request->validate([
            'suggestion_ids' => ['required', 'array', 'min:1'],
            'suggestion_ids.*' => ['integer', 'distinct'],
            'status' => ['required', 'string', Rule::enum(MarketingSuggestionStatus::class), Rule::notIn([MarketingSuggestionStatus::Proposed->value])],
            'note' => ['required', 'string', 'max:1000'],
            'user_confirmed' => ['sometimes', 'boolean'],
        ]);

        try {
            $suggestions = $change(
                array_values(array_map('intval', $input['suggestion_ids'])),
                MarketingSuggestionStatus::from($input['status']),
                trim($input['note']),
                'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'),
                userConfirmed: (bool) ($input['user_confirmed'] ?? false),
            );
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        }

        return $this->answer(['suggestions' => array_map(fn (MarketingSuggestion $suggestion): array => MarketingFacts::suggestion($suggestion), $suggestions)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'suggestion_ids' => $schema->array()->max(ChangeMarketingSuggestionStatus::MAX_ITEMS)->items($schema->integer())->required(),
            'status' => $schema->string()->enum(['approved', 'applied', 'dismissed'])->required(),
            'note' => $schema->string()->description('Why, in the user\'s words where they gave them.')->required(),
            'user_confirmed' => $schema->boolean()->description('true only after the user said yes in chat to exactly these suggestions; required for approved and applied.'),
        ];
    }
}
