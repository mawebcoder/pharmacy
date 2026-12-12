<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\AssignMarketingSuggestions;
use App\Modules\Seo\Enums\MarketingSuggestionFixer;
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

#[Name('marketing_assign_suggestions')]
#[Description('Gives marketing suggestions (1–50) the admin responsible for them (admin_id from marketing_list_admins), and optionally another fixer: for a suggestion no skill could apply, the skill with an MCP tool for it (the user picked «by MCP») or manual (the user picked «by hand»). Bookkeeping only: it changes nothing on the site and never the status. Needs user_confirmed true: send it ONLY after the user chose the admin (and the fixer) in chat. The admin must be active.')]
#[IsIdempotent]
final class MarketingAssignSuggestions extends SeoTool
{
    public function handle(Request $request, AssignMarketingSuggestions $assign): Response|ResponseFactory
    {
        $input = $request->validate([
            'suggestion_ids' => ['required', 'array', 'min:1'],
            'suggestion_ids.*' => ['integer', 'distinct'],
            'admin_id' => ['required', 'integer'],
            'fixer' => ['sometimes', 'string', Rule::enum(MarketingSuggestionFixer::class)],
            'user_confirmed' => ['sometimes', 'boolean'],
        ]);

        try {
            $suggestions = $assign(
                array_values(array_map('intval', $input['suggestion_ids'])),
                (int) $input['admin_id'],
                isset($input['fixer']) ? MarketingSuggestionFixer::from($input['fixer']) : null,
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
            'suggestion_ids' => $schema->array()->max(AssignMarketingSuggestions::MAX_ITEMS)->items($schema->integer())->required(),
            'admin_id' => $schema->integer()->description('From marketing_list_admins.')->required(),
            'fixer' => $schema->string()->enum(array_column(MarketingSuggestionFixer::cases(), 'value'))->description('Only to change who fixes it, as the user chose.'),
            'user_confirmed' => $schema->boolean()->description('true only after the user chose this admin in chat.')->required(),
        ];
    }
}
