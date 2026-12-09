<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Models\MarketingAnalysis;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A run of google-stack-data-gatherer over 28 days of Search Console data, with one observed search finding (id
 * search-1), a stat dataset and a bar chart of pages.
 *
 * @extends Factory<MarketingAnalysis>
 */
final class MarketingAnalysisFactory extends Factory
{
    protected $model = MarketingAnalysis::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            MarketingAnalysis::COLUMN_IDEMPOTENCY_KEY => 'analysis-'.Str::uuid()->toString(),
            MarketingAnalysis::COLUMN_SKILL => MarketingSkill::GoogleStackDataGatherer,
            MarketingAnalysis::COLUMN_RUN_KEY => null,
            MarketingAnalysis::COLUMN_CONTENT_HASH => hash('sha256', Str::random()),
            MarketingAnalysis::COLUMN_TITLE => 'تحلیل جستجوی ۲۸ روز اخیر',
            MarketingAnalysis::COLUMN_SUMMARY => 'سایت تازه در گوگل دیده می‌شود و بیشتر کلیک‌ها از جستجوی برند است.',
            MarketingAnalysis::COLUMN_SCOPE => ['search'],
            MarketingAnalysis::COLUMN_PERIOD_START => '2026-11-09',
            MarketingAnalysis::COLUMN_PERIOD_END => '2026-12-06',
            MarketingAnalysis::COLUMN_SOURCES => [[
                'tool' => 'gsc_query_performance',
                'window_start' => '2026-11-09',
                'window_end' => '2026-12-06',
                'captured_at' => '2026-12-09T20:00:00+00:00',
                'reference' => null,
                'note' => null,
            ]],
            MarketingAnalysis::COLUMN_GAPS => [['source' => 'ga4', 'reason' => 'Not connected.']],
            MarketingAnalysis::COLUMN_SECTIONS => [[
                'area' => 'search',
                'title' => 'عملکرد جستجو',
                'summary' => null,
                'findings' => [[
                    'id' => 'search-1',
                    'severity' => 'high',
                    'title' => 'نمایش کم در گوگل',
                    'detail' => 'سایت از ۲۰۲۶-۱۱-۳۰ در نتایج دیده می‌شود.',
                    'basis' => 'observed',
                    'metrics' => [['name' => 'impressions', 'value' => 35, 'unit' => null]],
                    'paths' => ['/'],
                ]],
            ]],
            MarketingAnalysis::COLUMN_DATASETS => [
                [
                    'key' => 'totals',
                    'title' => 'جمع ۲۸ روز',
                    'kind' => 'stat',
                    'description' => null,
                    'basis' => 'observed',
                    'columns' => [['key' => 'label', 'label' => 'شاخص', 'type' => 'text'], ['key' => 'value', 'label' => 'مقدار', 'type' => 'number']],
                    'rows' => [['label' => 'کلیک', 'value' => 14], ['label' => 'نمایش', 'value' => 35]],
                ],
                [
                    'key' => 'top_pages',
                    'title' => 'صفحه‌های پرکلیک',
                    'kind' => 'bar',
                    'description' => null,
                    'basis' => 'observed',
                    'columns' => [['key' => 'path', 'label' => 'صفحه', 'type' => 'text'], ['key' => 'clicks', 'label' => 'کلیک', 'type' => 'number']],
                    'rows' => [['path' => '/', 'clicks' => 8], ['path' => '/categories', 'clicks' => 2]],
                ],
            ],
            MarketingAnalysis::COLUMN_FINDINGS_COUNT => 1,
            MarketingAnalysis::COLUMN_CREATED_BY => 'agent:test',
        ];
    }

    public function forSkill(MarketingSkill $skill): self
    {
        return $this->state([MarketingAnalysis::COLUMN_SKILL => $skill]);
    }
}
