<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Catalog\Queries\AdminOptions;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Shared\Support\JalaliDate;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The charts of the marketing panel («بازاریابی»), as Chart.js definitions built from one Search Console snapshot. Each
 * chart has a key the pages name (SearchConsoleChart::make(['chart' => …])); the figures are exactly the snapshot's.
 *
 * @phpstan-type Chart array{type: string, heading: string, description: string|null, data: array<string, mixed>, options: array<string, mixed>}
 */
final readonly class SearchConsoleCharts
{
    public const string TEAL = '#0F766E';

    public const string AMBER = '#F59E0B';

    public const string SLATE = '#94A3B8';

    public const string RED = '#DC2626';

    public const string GREEN = '#16A34A';

    /** Colours for slices and categories, in order. */
    public const array PALETTE = ['#0F766E', '#F59E0B', '#2563EB', '#DB2777', '#7C3AED', '#16A34A', '#EA580C', '#64748B'];

    /** Words that make a search a brand search: the store itself, plus every brand name (added at run time). */
    public const array STORE_TERMS = ['هوتانا', 'hutana'];

    public function __construct(private AdminOptions $catalog) {}

    /**
     * @return Chart
     */
    public function definition(string $chart, SearchConsoleSnapshot $snapshot): array
    {
        return match ($chart) {
            'daily_traffic' => $this->dailyTraffic($snapshot),
            'daily_quality' => $this->dailyQuality($snapshot),
            'query_scatter' => $this->queryScatter($snapshot),
            'rank_buckets' => $this->rankBuckets($snapshot),
            'brand_split' => $this->brandSplit($snapshot),
            'top_pages' => $this->topPages($snapshot),
            'page_types' => $this->pageTypes($snapshot),
            'page_movers' => $this->pageMovers($snapshot),
            'coverage' => $this->coverage($snapshot),
            'sitemap_urls' => $this->sitemapUrls($snapshot),
            'devices' => $this->devices($snapshot),
            'countries' => $this->countries($snapshot),
            'appearance' => $this->appearance($snapshot),
            'search_types' => $this->searchTypes($snapshot),
            default => throw new InvalidArgumentException("Unknown Search Console chart: {$chart}"),
        };
    }

    /**
     * Daily clicks and impressions of the period, the comparison period's clicks dashed underneath, day by day.
     *
     * @return Chart
     */
    private function dailyTraffic(SearchConsoleSnapshot $snapshot): array
    {
        $current = $this->byDay($snapshot->dataset('daily.current'), $snapshot->getPeriod()->start, $snapshot->getPeriod()->days());
        $baseline = $this->byDay($snapshot->dataset('daily.baseline'), $snapshot->getBaseline()->start, $snapshot->getBaseline()->days());

        return $this->chart('line', 'کلیک و نمایش روزانه', 'سبز کلیک، نارنجی نمایش؛ خط‌چین خاکستری کلیک دورهٔ قبل است.', [
            'labels' => array_keys($current),
            'datasets' => [
                ['label' => 'کلیک', 'data' => array_column(array_values($current), 'clicks'), 'borderColor' => self::TEAL, 'backgroundColor' => self::TEAL, 'yAxisID' => 'y', 'tension' => 0.3],
                ['label' => 'کلیک دورهٔ مقایسه', 'data' => array_column(array_values($baseline), 'clicks'), 'borderColor' => self::SLATE, 'backgroundColor' => self::SLATE, 'borderDash' => [6, 4], 'yAxisID' => 'y', 'tension' => 0.3, 'pointRadius' => 0],
                ['label' => 'نمایش', 'data' => array_column(array_values($current), 'impressions'), 'borderColor' => self::AMBER, 'backgroundColor' => self::AMBER, 'yAxisID' => 'y1', 'tension' => 0.3],
            ],
        ], [
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left', 'title' => ['display' => true, 'text' => 'کلیک']],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'نمایش']],
            ],
        ]);
    }

    /**
     * Daily CTR and average position; the position axis is reversed so up means better.
     *
     * @return Chart
     */
    private function dailyQuality(SearchConsoleSnapshot $snapshot): array
    {
        $current = $this->byDay($snapshot->dataset('daily.current'), $snapshot->getPeriod()->start, $snapshot->getPeriod()->days());

        return $this->chart('line', 'CTR و میانگین جایگاه روزانه', 'بالا رفتن خط جایگاه یعنی رتبهٔ بهتر (محورش برعکس است).', [
            'labels' => array_keys($current),
            'datasets' => [
                ['label' => 'CTR (٪)', 'data' => array_map(fn (array $day): ?float => $day['impressions'] > 0 ? round($day['ctr'] * 100, 1) : null, array_values($current)), 'borderColor' => self::TEAL, 'backgroundColor' => self::TEAL, 'yAxisID' => 'y', 'spanGaps' => true, 'tension' => 0.3],
                ['label' => 'میانگین جایگاه', 'data' => array_map(fn (array $day): ?float => $day['impressions'] > 0 ? $day['position'] : null, array_values($current)), 'borderColor' => self::AMBER, 'backgroundColor' => self::AMBER, 'yAxisID' => 'y1', 'spanGaps' => true, 'tension' => 0.3],
            ],
        ], [
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left', 'title' => ['display' => true, 'text' => 'CTR ٪']],
                'y1' => ['reverse' => true, 'min' => 1, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'جایگاه']],
            ],
        ]);
    }

    /**
     * Each query as a bubble: position across, CTR up, size by impressions (the 200 with the most impressions).
     *
     * @return Chart
     */
    private function queryScatter(SearchConsoleSnapshot $snapshot): array
    {
        $queries = array_values(array_filter($snapshot->dataset('queries'), fn (array $row): bool => $row['impressions_after'] > 0));
        usort($queries, fn (array $a, array $b): int => $b['impressions_after'] <=> $a['impressions_after']);
        $queries = array_slice($queries, 0, 200);
        $largest = max(1, $queries[0]['impressions_after'] ?? 1);

        return $this->chart('bubble', 'CTR در برابر جایگاه', 'هر دایره یک عبارت؛ بزرگ‌تر یعنی بیشتر دیده شده. راست یعنی رتبهٔ بهتر، بالا یعنی کلیک بیشتر.', [
            'datasets' => [[
                'label' => 'عبارت‌ها',
                'data' => array_map(fn (array $row): array => [
                    'x' => $row['position_after'],
                    'y' => round($row['ctr_after'] * 100, 1),
                    'r' => round(4 + 16 * sqrt($row['impressions_after'] / $largest), 1),
                    'label' => $row['query'],
                ], $queries),
                'backgroundColor' => 'rgba(15, 118, 110, 0.45)',
                'borderColor' => self::TEAL,
            ]],
        ], [
            'scales' => [
                'x' => ['reverse' => true, 'min' => 0, 'title' => ['display' => true, 'text' => 'میانگین جایگاه']],
                'y' => ['beginAtZero' => true, 'title' => ['display' => true, 'text' => 'CTR ٪']],
            ],
            'plugins' => ['legend' => ['display' => false]],
        ]);
    }

    /**
     * How many queries rank 1–3, 4–10, 11–20 and beyond, in both periods.
     *
     * @return Chart
     */
    private function rankBuckets(SearchConsoleSnapshot $snapshot): array
    {
        $buckets = ['۱ تا ۳' => [1, 3.49], '۴ تا ۱۰' => [3.5, 10.49], '۱۱ تا ۲۰' => [10.5, 20.49], '۲۱ به بعد' => [20.5, PHP_FLOAT_MAX]];
        $count = fn (string $suffix): array => array_map(fn (array $range): int => count(array_filter(
            $snapshot->dataset('queries'),
            fn (array $row): bool => $row['impressions_'.$suffix] > 0 && $row['position_'.$suffix] !== null && $row['position_'.$suffix] >= $range[0] && $row['position_'.$suffix] <= $range[1],
        )), array_values($buckets));

        return $this->chart('bar', 'تعداد عبارت در هر بازهٔ جایگاه', 'بیشتر شدن ستون «۱ تا ۳» و «۴ تا ۱۰» یعنی رتبه‌ها بهتر شده است.', [
            'labels' => array_keys($buckets),
            'datasets' => [
                ['label' => 'دورهٔ مقایسه', 'data' => $count('before'), 'backgroundColor' => self::SLATE],
                ['label' => 'این دوره', 'data' => $count('after'), 'backgroundColor' => self::TEAL],
            ],
        ]);
    }

    /**
     * Clicks and impressions from searches that name Hutana or one of its brands, against all others.
     *
     * @return Chart
     */
    private function brandSplit(SearchConsoleSnapshot $snapshot): array
    {
        $terms = [...self::STORE_TERMS, ...array_map(mb_strtolower(...), array_values($this->catalog->names('brand')))];

        $brand = ['clicks' => 0, 'impressions' => 0];
        $other = ['clicks' => 0, 'impressions' => 0];

        foreach ($snapshot->dataset('queries') as $row) {
            $query = mb_strtolower((string) $row['query']);
            $isBrand = array_any($terms, fn (string $term): bool => $term !== '' && str_contains($query, $term));
            $isBrand ? $brand['impressions'] += $row['impressions_after'] : $other['impressions'] += $row['impressions_after'];
            $isBrand ? $brand['clicks'] += $row['clicks_after'] : $other['clicks'] += $row['clicks_after'];
        }

        return $this->chart('bar', 'جستجوی برند در برابر عمومی', 'برند: عبارت‌هایی که «هوتانا» یا نام فارسی یکی از برندهای فروشگاه را دارند.', [
            'labels' => ['کلیک', 'نمایش'],
            'datasets' => [
                ['label' => 'برند', 'data' => [$brand['clicks'], $brand['impressions']], 'backgroundColor' => self::TEAL],
                ['label' => 'عمومی', 'data' => [$other['clicks'], $other['impressions']], 'backgroundColor' => self::AMBER],
            ],
        ]);
    }

    /**
     * The 15 pages with the most impressions: their clicks and impressions.
     *
     * @return Chart
     */
    private function topPages(SearchConsoleSnapshot $snapshot): array
    {
        $pages = array_values(array_filter($snapshot->dataset('pages'), fn (array $row): bool => $row['impressions_after'] > 0));
        usort($pages, fn (array $a, array $b): int => [$b['clicks_after'], $b['impressions_after']] <=> [$a['clicks_after'], $a['impressions_after']]);
        $pages = array_slice($pages, 0, 15);

        return $this->chart('bar', 'صفحه‌های برتر', 'بر اساس کلیک، سپس نمایش', [
            'labels' => array_map(fn (array $row): string => (string) ($row['path'] ?? $row['page']), $pages),
            'datasets' => [
                ['label' => 'کلیک', 'data' => array_column($pages, 'clicks_after'), 'backgroundColor' => self::TEAL],
                ['label' => 'نمایش', 'data' => array_column($pages, 'impressions_after'), 'backgroundColor' => self::AMBER],
            ],
        ], ['indexAxis' => 'y']);
    }

    /**
     * Impressions by kind of page.
     *
     * @return Chart
     */
    private function pageTypes(SearchConsoleSnapshot $snapshot): array
    {
        $byType = [];

        foreach ($snapshot->dataset('pages') as $row) {
            $byType[$row['type'] ?? 'other'] = ($byType[$row['type'] ?? 'other'] ?? 0) + $row['impressions_after'];
        }

        arsort($byType);

        return $this->chart('doughnut', 'نمایش بر اساس نوع صفحه', 'هر رنگ سهم یک نوع صفحه از دیده شدن در گوگل.', [
            'labels' => array_map(fn (string $type): string => SearchConsoleFindings::PAGE_TYPE_LABELS[$type] ?? $type, array_keys($byType)),
            'datasets' => [['label' => 'نمایش', 'data' => array_values($byType), 'backgroundColor' => array_slice(self::PALETTE, 0, count($byType))]],
        ], ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]]);
    }

    /**
     * The pages that gained and lost the most clicks against the comparison period.
     *
     * @return Chart
     */
    private function pageMovers(SearchConsoleSnapshot $snapshot): array
    {
        $pages = array_values(array_filter($snapshot->dataset('pages'), fn (array $row): bool => $row['clicks_change'] !== 0));
        usort($pages, fn (array $a, array $b): int => $b['clicks_change'] <=> $a['clicks_change']);
        $movers = count($pages) > 10 ? [...array_slice($pages, 0, 5), ...array_slice($pages, -5)] : $pages;

        return $this->chart('bar', 'بیشترین رشد و افت کلیک', 'تغییر کلیک هر صفحه نسبت به دورهٔ مقایسه', [
            'labels' => array_map(fn (array $row): string => (string) ($row['path'] ?? $row['page']), $movers),
            'datasets' => [[
                'label' => 'تغییر کلیک',
                'data' => array_column($movers, 'clicks_change'),
                'backgroundColor' => array_map(fn (array $row): string => $row['clicks_change'] > 0 ? self::GREEN : self::RED, $movers),
            ]],
        ], ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]]);
    }

    /**
     * The inspected pages by Google's coverage state.
     *
     * @return Chart
     */
    private function coverage(SearchConsoleSnapshot $snapshot): array
    {
        $states = [];

        foreach ($snapshot->dataset('inspections') as $row) {
            $state = isset($row['error']) ? 'بررسی‌نشده' : (string) ($row['coverage_state'] ?? 'نامشخص');
            $states[$state] = ($states[$state] ?? 0) + 1;
        }

        arsort($states);

        return $this->chart('doughnut', 'وضعیت ایندکس صفحه‌های بررسی‌شده', 'از URL Inspection گوگل', [
            'labels' => array_keys($states),
            'datasets' => [['label' => 'صفحه', 'data' => array_values($states), 'backgroundColor' => array_slice(self::PALETTE, 0, count($states))]],
        ], ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]]);
    }

    /**
     * URLs submitted in each sitemap, with its errors and warnings.
     *
     * @return Chart
     */
    private function sitemapUrls(SearchConsoleSnapshot $snapshot): array
    {
        $sitemaps = $snapshot->dataset('sitemaps');

        return $this->chart('bar', 'نقشه‌های سایت ارسال‌شده', 'نشانی‌های ارسال‌شده، خطا و هشدار هر نقشه', [
            'labels' => array_map(fn (array $row): string => (string) parse_url((string) $row['path'], PHP_URL_PATH), $sitemaps),
            'datasets' => [
                ['label' => 'نشانی ارسال‌شده', 'data' => array_map(fn (array $row): int => array_sum(array_column($row['contents'], 'submitted')), $sitemaps), 'backgroundColor' => self::TEAL],
                ['label' => 'خطا', 'data' => array_column($sitemaps, 'errors'), 'backgroundColor' => self::RED],
                ['label' => 'هشدار', 'data' => array_column($sitemaps, 'warnings'), 'backgroundColor' => self::AMBER],
            ],
        ]);
    }

    /**
     * Clicks and impressions per device in this period, with the average position on its own axis.
     *
     * @return Chart
     */
    private function devices(SearchConsoleSnapshot $snapshot): array
    {
        $devices = $snapshot->dataset('devices');

        return $this->chart('bar', 'دستگاه‌ها', 'ستون‌ها کلیک و نمایش؛ نقطهٔ قرمز رتبه (بالاتر یعنی بهتر).', [
            'labels' => array_map(fn (array $row): string => SearchConsoleFindings::DEVICE_LABELS[$row['device']] ?? (string) $row['device'], $devices),
            'datasets' => [
                ['label' => 'کلیک', 'data' => array_column($devices, 'clicks_after'), 'backgroundColor' => self::TEAL, 'yAxisID' => 'y'],
                ['label' => 'نمایش', 'data' => array_column($devices, 'impressions_after'), 'backgroundColor' => self::AMBER, 'yAxisID' => 'y'],
                ['type' => 'line', 'label' => 'میانگین جایگاه', 'data' => array_column($devices, 'position_after'), 'borderColor' => self::RED, 'backgroundColor' => self::RED, 'showLine' => false, 'pointRadius' => 6, 'yAxisID' => 'y1'],
            ],
        ], [
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left'],
                'y1' => ['reverse' => true, 'min' => 1, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'جایگاه']],
            ],
        ]);
    }

    /**
     * The 10 countries with the most impressions.
     *
     * @return Chart
     */
    private function countries(SearchConsoleSnapshot $snapshot): array
    {
        $countries = array_values(array_filter($snapshot->dataset('countries'), fn (array $row): bool => $row['impressions_after'] > 0));
        usort($countries, fn (array $a, array $b): int => $b['impressions_after'] <=> $a['impressions_after']);
        $countries = array_slice($countries, 0, 10);

        return $this->chart('bar', 'کشورها', 'ده کشور با بیشترین نمایش؛ IRN یعنی ایران.', [
            'labels' => array_map(fn (array $row): string => mb_strtoupper((string) $row['country']), $countries),
            'datasets' => [
                ['label' => 'کلیک', 'data' => array_column($countries, 'clicks_after'), 'backgroundColor' => self::TEAL],
                ['label' => 'نمایش', 'data' => array_column($countries, 'impressions_after'), 'backgroundColor' => self::AMBER],
            ],
        ]);
    }

    /**
     * Impressions per search appearance (rich results Google showed).
     *
     * @return Chart
     */
    private function appearance(SearchConsoleSnapshot $snapshot): array
    {
        $appearance = $snapshot->dataset('appearance');

        return $this->chart('bar', 'نمایش ویژه در نتایج', $appearance === [] ? 'گوگل هنوز نمایش ویژه‌ای برای هوتانا گزارش نکرده است.' : null, [
            'labels' => array_column($appearance, 'searchAppearance'),
            'datasets' => [
                ['label' => 'کلیک', 'data' => array_column($appearance, 'clicks'), 'backgroundColor' => self::TEAL],
                ['label' => 'نمایش', 'data' => array_column($appearance, 'impressions'), 'backgroundColor' => self::AMBER],
            ],
        ]);
    }

    /**
     * Impressions and clicks per search type (web, image, video, news, Discover).
     *
     * @return Chart
     */
    private function searchTypes(SearchConsoleSnapshot $snapshot): array
    {
        $labels = ['web' => 'وب', 'image' => 'تصویر', 'video' => 'ویدئو', 'news' => 'اخبار', 'discover' => 'Discover'];
        $types = $snapshot->dataset('search_types');

        return $this->chart('bar', 'نوع جستجو', 'وب یعنی جستجوی معمولی گوگل.', [
            'labels' => array_map(fn (array $row): string => $labels[$row['type']] ?? (string) $row['type'], $types),
            'datasets' => [
                ['label' => 'کلیک', 'data' => array_column($types, 'clicks'), 'backgroundColor' => self::TEAL],
                ['label' => 'نمایش', 'data' => array_column($types, 'impressions'), 'backgroundColor' => self::AMBER],
            ],
        ]);
    }

    /**
     * Every day of a period with its figures (zeros on days Google has no row for), keyed by its Jalali date.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array{clicks: int, impressions: int, ctr: float, position: float}>
     */
    private function byDay(array $rows, CarbonImmutable $start, int $days): array
    {
        $byDate = array_column($rows, null, 'date');
        $series = [];

        for ($day = 0; $day < $days; $day++) {
            $date = $start->addDays($day);
            $row = $byDate[$date->toDateString()] ?? [];
            // Month and day only while they cannot repeat within the period.
            $series[JalaliDate::format($date, $days > 300 ? 'Y/m/d' : 'm/d')] = [
                'clicks' => (int) ($row['clicks'] ?? 0),
                'impressions' => (int) ($row['impressions'] ?? 0),
                'ctr' => (float) ($row['ctr'] ?? 0),
                'position' => (float) ($row['position'] ?? 0),
            ];
        }

        return $series;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     * @return Chart
     */
    private function chart(string $type, string $heading, ?string $description, array $data, array $options = []): array
    {
        return ['type' => $type, 'heading' => $heading, 'description' => $description, 'data' => $data, 'options' => $options];
    }
}
