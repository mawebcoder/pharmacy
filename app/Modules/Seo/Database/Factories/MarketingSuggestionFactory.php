<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Seo\Enums\MarketingArea;
use App\Modules\Seo\Enums\MarketingSuggestionFixer;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A proposed, first-priority search suggestion for the home page, from finding search-1 of a new analysis.
 *
 * @extends Factory<MarketingSuggestion>
 */
final class MarketingSuggestionFactory extends Factory
{
    protected $model = MarketingSuggestion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            MarketingSuggestion::COLUMN_MARKETING_ANALYSIS_ID => MarketingAnalysis::factory(),
            MarketingSuggestion::COLUMN_BATCH_KEY => 'suggestions-'.Str::uuid()->toString(),
            MarketingSuggestion::COLUMN_BATCH_HASH => hash('sha256', Str::random()),
            MarketingSuggestion::COLUMN_POSITION => 0,
            MarketingSuggestion::COLUMN_AREA => MarketingArea::Search,
            MarketingSuggestion::COLUMN_TYPE => 'title_rewrite',
            MarketingSuggestion::COLUMN_FIXER => MarketingSuggestionFixer::SeoOptimize,
            MarketingSuggestion::COLUMN_TITLE => 'عنوان صفحهٔ اصلی را روشن‌تر کنید',
            MarketingSuggestion::COLUMN_DETAIL => 'عبارت اصلی را اول عنوان بیاورید.',
            MarketingSuggestion::COLUMN_PRIORITY => 1,
            MarketingSuggestion::COLUMN_IMPACT => 'high',
            MarketingSuggestion::COLUMN_EFFORT => 'low',
            MarketingSuggestion::COLUMN_TARGET_PATH => '/',
            MarketingSuggestion::COLUMN_MAIN_KEYWORD => 'خرید آنلاین محصولات آرایشی',
            MarketingSuggestion::COLUMN_FINDING_REFS => ['search-1'],
            MarketingSuggestion::COLUMN_STATUS => MarketingSuggestionStatus::Proposed,
            MarketingSuggestion::COLUMN_CREATED_BY => 'agent:test',
        ];
    }

    public function approved(): self
    {
        return $this->state([MarketingSuggestion::COLUMN_STATUS => MarketingSuggestionStatus::Approved]);
    }
}
