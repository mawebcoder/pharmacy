<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\SaveMarketingSuggestions;
use App\Modules\Seo\Enums\MarketingArea;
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

#[Name('marketing_save_suggestions')]
#[Description('Saves suggestions (1–50) for a saved analysis on the server for the «پیشنهادها» page, all or nothing, each with status proposed. It changes nothing on the site. Each: area, type (e.g. title_rewrite, landing_page, internal_links, schema_fix, cro_test, feed_fix, budget_cut), title, detail, priority 1 (first) to 3, impact and effort (high, medium, low), target_path (a site path), main_keyword (one per page), fixer (the skill that applies it: hutana-seo-optimize, hutana-tags, hutana-search-synonyms, hutana-guide-content, hutana-analytics-events, hutana-tag-manager, product-ux-codebase-growth, or manual), finding_refs (finding ids of the analysis it comes from; unknown ids are refused), and before and after text for rewrites. idempotency_key works as in marketing_save_analysis. No personal data. Health topics: no treatment, cure or guaranteed-result claims. They arrive with no admin: then ask the user who gets each group and call marketing_assign_suggestions.')]
#[IsIdempotent]
final class MarketingSaveSuggestions extends SeoTool
{
    public function handle(Request $request, SaveMarketingSuggestions $save): Response|ResponseFactory
    {
        $input = $request->validate([
            'analysis_id' => ['required', 'integer'],
            'idempotency_key' => ['required', 'string', 'between:8,100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.area' => ['required', 'string', Rule::enum(MarketingArea::class)],
            'items.*.type' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'],
            'items.*.fixer' => ['required', 'string', Rule::enum(MarketingSuggestionFixer::class)],
            'items.*.title' => ['required', 'string', 'max:200'],
            'items.*.detail' => ['required', 'string', 'max:5000'],
            'items.*.priority' => ['required', 'integer', 'between:1,3'],
            'items.*.impact' => ['required', 'string', Rule::in(MarketingSuggestion::LEVELS)],
            'items.*.effort' => ['required', 'string', Rule::in(MarketingSuggestion::LEVELS)],
            'items.*.target_path' => ['nullable', 'string', 'max:255', 'starts_with:/'],
            'items.*.main_keyword' => ['nullable', 'string', 'max:150'],
            'items.*.finding_refs' => ['sometimes', 'array', 'max:20'],
            'items.*.finding_refs.*' => ['string', 'max:40'],
            'items.*.before' => ['nullable', 'string', 'max:5000'],
            'items.*.after' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $saved = $save((int) $input['analysis_id'], $input['idempotency_key'], $input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        }

        return $this->answer([
            'replayed' => $saved['replayed'],
            'analysis_id' => $saved['analysis']->getId(),
            'suggestions' => array_map(fn (MarketingSuggestion $suggestion): array => MarketingFacts::suggestion($suggestion), $saved['suggestions']),
            'url' => url(MarketingFacts::SUGGESTIONS_PATH),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        $level = $schema->string()->enum(MarketingSuggestion::LEVELS);

        return [
            'analysis_id' => $schema->integer()->description('From marketing_save_analysis.')->required(),
            'idempotency_key' => $schema->string()->description('Unique per set, e.g. suggestions-2026-12-09-search.')->required(),
            'items' => $schema->array()->max(SaveMarketingSuggestions::MAX_ITEMS)->items($schema->object([
                'area' => $schema->string()->enum(array_column(MarketingArea::cases(), 'value'))->required(),
                'type' => $schema->string()->description('lowercase_with_underscores, e.g. title_rewrite.')->required(),
                'fixer' => $schema->string()->enum(array_column(MarketingSuggestionFixer::cases(), 'value'))
                    ->description('The skill that carries it out when the user gives it this suggestion\'s id; manual when no skill can and an admin does it by hand.')->required(),
                'title' => $schema->string()->description('In Persian, what to do.')->required(),
                'detail' => $schema->string()->description('In Persian: why, the evidence, how to do it, how to check it worked.')->required(),
                'priority' => $schema->integer()->description('1 first, 3 last.')->required(),
                'impact' => $level->required(),
                'effort' => $level->required(),
                'target_path' => $schema->string()->description('The site path it changes, e.g. /brands/shilander.'),
                'main_keyword' => $schema->string()->description('The one main keyword for that page.'),
                'finding_refs' => $schema->array()->items($schema->string())->description('Finding ids of the analysis.'),
                'before' => $schema->string()->description('The current text, for rewrites.'),
                'after' => $schema->string()->description('The suggested text, for rewrites.'),
            ]))->required(),
        ];
    }
}
