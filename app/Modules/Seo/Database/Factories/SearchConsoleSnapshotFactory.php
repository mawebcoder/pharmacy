<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Queries\SearchConsoleReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A ready Search Console snapshot of the last 28 days against the 28 before, with made-up figures in every dataset the
 * marketing panel reads (SearchConsoleReport::build()).
 *
 * @extends Factory<SearchConsoleSnapshot>
 */
final class SearchConsoleSnapshotFactory extends Factory
{
    protected $model = SearchConsoleSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $period = SearchConsolePeriod::lastDays(28);
        $baseline = $period->previous();

        return [
            SearchConsoleSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Ready,
            SearchConsoleSnapshot::COLUMN_DAYS => 28,
            SearchConsoleSnapshot::COLUMN_COMPARE_TO => SearchConsoleSnapshot::COMPARE_PREVIOUS,
            SearchConsoleSnapshot::COLUMN_PERIOD_START => $period->start->toDateString(),
            SearchConsoleSnapshot::COLUMN_PERIOD_END => $period->end->toDateString(),
            SearchConsoleSnapshot::COLUMN_BASELINE_START => $baseline->start->toDateString(),
            SearchConsoleSnapshot::COLUMN_BASELINE_END => $baseline->end->toDateString(),
            SearchConsoleSnapshot::COLUMN_PROPERTY => 'sc-domain:hutana.ir',
            SearchConsoleSnapshot::COLUMN_DATA => self::sampleData($period, $baseline),
            SearchConsoleSnapshot::COLUMN_STARTED_AT => now()->subMinutes(3),
            SearchConsoleSnapshot::COLUMN_FINISHED_AT => now(),
        ];
    }

    public function pending(): self
    {
        return $this->state([
            SearchConsoleSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Pending,
            SearchConsoleSnapshot::COLUMN_PROPERTY => null,
            SearchConsoleSnapshot::COLUMN_DATA => null,
            SearchConsoleSnapshot::COLUMN_STARTED_AT => null,
            SearchConsoleSnapshot::COLUMN_FINISHED_AT => null,
        ]);
    }

    public function failed(string $error = 'Search Console answered 403: User does not have sufficient permission for site.'): self
    {
        return $this->pending()->state([
            SearchConsoleSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Failed,
            SearchConsoleSnapshot::COLUMN_ERROR => $error,
            SearchConsoleSnapshot::COLUMN_FINISHED_AT => now(),
        ]);
    }

    /**
     * Figures shaped like SearchConsoleReport::build(): a small store growing from almost nothing.
     *
     * @return array<string, mixed>
     */
    public static function sampleData(SearchConsolePeriod $period, SearchConsolePeriod $baseline): array
    {
        $day = fn (SearchConsolePeriod $range, float $scale): array => array_map(function (int $index) use ($range, $scale): array {
            $impressions = (int) round((20 + $index * 3 + ($index % 7 === 5 ? 15 : 0)) * $scale);
            $clicks = (int) round($impressions * 0.09);

            return ['date' => $range->start->addDays($index)->toDateString(), 'clicks' => $clicks, 'impressions' => $impressions, 'ctr' => $impressions === 0 ? 0.0 : round($clicks / $impressions, 4), 'position' => round(14 - $index * 0.15 * $scale, 1)];
        }, range(0, $range->days() - 1));
        $current = $day($period, 1.0);
        $previous = $day($baseline, 0.55);
        $sum = fn (array $days): array => [
            'clicks' => $clicks = array_sum(array_column($days, 'clicks')),
            'impressions' => $impressions = array_sum(array_column($days, 'impressions')),
            'ctr' => $impressions === 0 ? 0.0 : round($clicks / $impressions, 4),
            'position' => round(array_sum(array_column($days, 'position')) / max(1, count($days)), 1),
        ];
        $compared = fn (string $key, string $value, array $before, array $after): array => [
            $key => $value,
            'clicks_before' => $before[0], 'clicks_after' => $after[0], 'clicks_change' => $after[0] - $before[0], 'clicks_change_percent' => $before[0] === 0 ? null : round(($after[0] - $before[0]) / $before[0] * 100, 1),
            'impressions_before' => $before[1], 'impressions_after' => $after[1], 'impressions_change' => $after[1] - $before[1], 'impressions_change_percent' => $before[1] === 0 ? null : round(($after[1] - $before[1]) / $before[1] * 100, 1),
            'ctr_before' => $before[1] === 0 ? 0.0 : round($before[0] / $before[1], 4), 'ctr_after' => $after[1] === 0 ? 0.0 : round($after[0] / $after[1], 4),
            'position_before' => $before[2], 'position_after' => $after[2], 'position_change' => $before[2] === null || $after[2] === null ? null : round($after[2] - $before[2], 1),
        ];
        $queries = [
            ['جولیتا استی', [2, 40, 9.5], [14, 160, 4.2]],
            ['شیلاندر', [1, 30, 18.0], [6, 120, 11.4]],
            ['کرم ضد لک شیلاندر', [0, 0, null], [2, 95, 8.7]],
            ['ژل شستشوی صورت جولیتا استی', [0, 20, 39.0], [1, 85, 12.3]],
            ['ضد آفتاب ضد لک', [3, 60, 7.0], [1, 70, 9.8]],
            ['شامپو ضد ریزش مو', [0, 15, 22.0], [3, 140, 6.1]],
            ['کرم اوره ۱۰ درصد', [1, 25, 8.0], [0, 60, 7.4]],
            ['مولتی ویتامین فلوبیون', [0, 0, null], [2, 40, 5.0]],
            ['هوتانا', [5, 8, 1.2], [9, 12, 1.1]],
            ['کرم چند منظوره', [2, 55, 6.0], [0, 0, null]],
        ];
        $pages = [
            ['/', [5, 10, 1.8], [12, 30, 1.6]],
            ['/brands/giulietta-osti', [1, 60, 21.0], [9, 260, 8.2]],
            ['/brands/shilander', [1, 45, 30.0], [4, 210, 14.5]],
            ['/products/sunscreen-anti-spot', [3, 60, 7.0], [1, 90, 6.4]],
            ['/products/shilander-anti-hair-loss-shampoo', [0, 15, 22.0], [3, 140, 6.1]],
            ['/categories/skin-care', [0, 5, 40.0], [1, 75, 18.0]],
            ['/products/moisturizing-ure-10-cream', [1, 25, 8.0], [0, 60, 7.4]],
            ['/products/multi-purpose-cream', [2, 55, 6.0], [0, 0, null]],
            ['/collections/winter-skin-care', [0, 0, null], [1, 30, 9.0]],
            ['/faq', [0, 3, 9.0], [1, 4, 5.0]],
        ];

        return [
            'property' => 'sc-domain:hutana.ir',
            'totals' => ['current' => $sum($current), 'baseline' => $sum($previous)],
            'daily' => ['current' => $current, 'baseline' => $previous],
            'queries' => array_map(fn (array $row): array => $compared('query', $row[0], $row[1], $row[2]), $queries),
            'pages' => array_map(fn (array $row): array => [...$compared('page', 'https://hutana.ir'.$row[0], $row[1], $row[2]), 'path' => $row[0], 'type' => SearchConsoleReport::pageType($row[0])], $pages),
            'query_pages' => [
                ['query' => 'جولیتا استی', 'page' => 'https://hutana.ir/brands/giulietta-osti', 'path' => '/brands/giulietta-osti', 'clicks' => 12, 'impressions' => 130, 'ctr' => 0.0923, 'position' => 4.0],
                ['query' => 'جولیتا استی', 'page' => 'https://hutana.ir/products/sunscreen-anti-spot', 'path' => '/products/sunscreen-anti-spot', 'clicks' => 2, 'impressions' => 30, 'ctr' => 0.0667, 'position' => 6.0],
                ['query' => 'شامپو ضد ریزش مو', 'page' => 'https://hutana.ir/brands/shilander', 'path' => '/brands/shilander', 'clicks' => 0, 'impressions' => 90, 'ctr' => 0.0, 'position' => 7.2],
                ['query' => 'شامپو ضد ریزش مو', 'page' => 'https://hutana.ir/products/shilander-anti-hair-loss-shampoo', 'path' => '/products/shilander-anti-hair-loss-shampoo', 'clicks' => 3, 'impressions' => 50, 'ctr' => 0.06, 'position' => 4.3],
            ],
            'devices' => [
                $compared('device', 'MOBILE', [6, 150, 16.0], [30, 820, 12.4]),
                $compared('device', 'DESKTOP', [4, 60, 9.0], [11, 240, 7.9]),
                $compared('device', 'TABLET', [0, 5, 20.0], [1, 15, 10.0]),
            ],
            'countries' => [
                $compared('country', 'irn', [9, 190, 11.0], [37, 950, 9.8]),
                $compared('country', 'deu', [1, 15, 14.0], [3, 60, 12.0]),
                $compared('country', 'usa', [0, 10, 20.0], [2, 45, 15.0]),
            ],
            'appearance' => [
                ['searchAppearance' => 'MERCHANT_LISTINGS', 'clicks' => 4, 'impressions' => 120, 'ctr' => 0.0333, 'position' => 8.1],
            ],
            'search_types' => [
                ['type' => 'web', 'clicks' => 42, 'impressions' => 1075, 'ctr' => 0.0391, 'position' => 11.0],
                ['type' => 'image', 'clicks' => 3, 'impressions' => 210, 'ctr' => 0.0143, 'position' => 18.0],
                ['type' => 'video', 'clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0],
                ['type' => 'news', 'clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0],
                ['type' => 'discover', 'clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0],
            ],
            'striking' => [
                ['query' => 'شیلاندر', 'clicks' => 6, 'impressions' => 120, 'ctr' => 0.05, 'position' => 11.4, 'landing_path' => '/brands/shilander', 'landing_name' => 'شیلاندر'],
                ['query' => 'کرم ضد لک شیلاندر', 'clicks' => 2, 'impressions' => 95, 'ctr' => 0.0211, 'position' => 8.7, 'landing_path' => null, 'landing_name' => null],
                ['query' => 'شامپو ضد ریزش مو', 'clicks' => 3, 'impressions' => 140, 'ctr' => 0.0214, 'position' => 6.1, 'landing_path' => '/products/shilander-anti-hair-loss-shampoo', 'landing_name' => 'شامپو ضد ریزش شیلاندر'],
            ],
            'ctr_anomalies' => [
                ['page' => 'https://hutana.ir/products/moisturizing-ure-10-cream', 'path' => '/products/moisturizing-ure-10-cream', 'clicks' => 0, 'impressions' => 60, 'ctr' => 0.0, 'position' => 7.4, 'expected_ctr' => 0.035, 'expected_from' => 'benchmark', 'missed_clicks' => 2, 'title' => 'کرم مرطوب‌کننده اوره ۱۰٪ | هوتانا', 'meta_description' => null],
            ],
            'sitemaps' => [
                ['path' => 'https://hutana.ir/sitemap.xml', 'last_submitted' => '2026-12-02T17:05:02.974Z', 'last_downloaded' => '2026-12-07T15:05:04.901Z', 'is_pending' => false, 'is_sitemaps_index' => true, 'errors' => 0, 'warnings' => 0, 'contents' => [['type' => 'web', 'submitted' => 122]]],
                ['path' => 'https://hutana.ir/sitemap_index.xml', 'last_submitted' => '2022-10-26T12:38:29.363Z', 'last_downloaded' => '2026-04-27T16:07:20.878Z', 'is_pending' => false, 'is_sitemaps_index' => true, 'errors' => 1, 'warnings' => 4, 'contents' => []],
            ],
            'inspections' => [
                ['path' => '/', 'url' => 'https://hutana.ir/', 'type' => 'home', 'verdict' => 'PASS', 'coverage_state' => 'Submitted and indexed', 'indexing_state' => 'INDEXING_ALLOWED', 'robots_txt_state' => 'ALLOWED', 'page_fetch_state' => 'SUCCESSFUL', 'google_canonical' => 'https://hutana.ir/', 'user_canonical' => 'https://hutana.ir/', 'canonical_mismatch' => false, 'last_crawl_time' => now()->subDays(2)->toIso8601String(), 'crawled_as' => 'MOBILE', 'sitemaps' => ['https://hutana.ir/sitemap.xml'], 'referring_urls' => [], 'rich_results_verdict' => null],
                ['path' => '/brands/giulietta-osti', 'url' => 'https://hutana.ir/brands/giulietta-osti', 'type' => 'brand', 'verdict' => 'PASS', 'coverage_state' => 'Submitted and indexed', 'indexing_state' => 'INDEXING_ALLOWED', 'robots_txt_state' => 'ALLOWED', 'page_fetch_state' => 'SUCCESSFUL', 'google_canonical' => 'https://hutana.ir/brands/giulietta-osti', 'user_canonical' => 'https://hutana.ir/brands/giulietta-osti', 'canonical_mismatch' => false, 'last_crawl_time' => now()->subDays(5)->toIso8601String(), 'crawled_as' => 'MOBILE', 'sitemaps' => [], 'referring_urls' => [], 'rich_results_verdict' => null],
                ['path' => '/categories/skin-care', 'url' => 'https://hutana.ir/categories/skin-care', 'type' => 'category', 'verdict' => 'NEUTRAL', 'coverage_state' => 'Discovered - currently not indexed', 'indexing_state' => 'INDEXING_ALLOWED', 'robots_txt_state' => 'ALLOWED', 'page_fetch_state' => null, 'google_canonical' => null, 'user_canonical' => null, 'canonical_mismatch' => false, 'last_crawl_time' => null, 'crawled_as' => null, 'sitemaps' => [], 'referring_urls' => [], 'rich_results_verdict' => null],
                ['path' => '/products/multi-purpose-cream', 'url' => 'https://hutana.ir/products/multi-purpose-cream', 'type' => 'product', 'verdict' => 'NEUTRAL', 'coverage_state' => 'Crawled - currently not indexed', 'indexing_state' => 'INDEXING_ALLOWED', 'robots_txt_state' => 'ALLOWED', 'page_fetch_state' => 'SUCCESSFUL', 'google_canonical' => 'https://hutana.ir/products/multi-purpose-cream?variant=2', 'user_canonical' => 'https://hutana.ir/products/multi-purpose-cream', 'canonical_mismatch' => true, 'last_crawl_time' => now()->subDays(40)->toIso8601String(), 'crawled_as' => 'MOBILE', 'sitemaps' => [], 'referring_urls' => [], 'rich_results_verdict' => 'PASS'],
            ],
        ];
    }
}
