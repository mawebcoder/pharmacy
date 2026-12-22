<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Queries\AnalyticsReport;
use App\Modules\Shared\Support\JalaliDate;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * The charts of the GA4 pages of the marketing panel («بازاریابی»), as Chart.js definitions built from one GA4
 * snapshot. Each chart has a key the pages name (AnalyticsChart::make(['chart' => …])), a heading and a one-line
 * description under it; the figures are exactly the snapshot's (amounts toman).
 *
 * @phpstan-type Chart array{type: string, heading: string, description: string|null, data: array<string, mixed>, options: array<string, mixed>}
 */
final readonly class AnalyticsCharts
{
    private const array NO_AXES = ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];

    /**
     * @return Chart
     */
    public function definition(string $chart, AnalyticsSnapshot $snapshot): array
    {
        return match ($chart) {
            'daily_traffic' => $this->dailyTraffic($snapshot),
            'daily_commerce' => $this->dailyCommerce($snapshot),
            'channels' => $this->channels($snapshot),
            'channel_value' => $this->channelValue($snapshot),
            'top_sources' => $this->topSources($snapshot),
            'top_pages' => $this->topPages($snapshot),
            'landing_pages' => $this->landingPages($snapshot),
            'top_products' => $this->topProducts($snapshot),
            'brands' => $this->items($snapshot, 'brands', 'itemBrand', 'برندها', 'ده برند پربازدید: دیده‌شدن، افزودن به سبد و خرید کالاهایشان.'),
            'categories' => $this->categories($snapshot),
            'lists' => $this->lists($snapshot),
            'funnel' => $this->funnel($snapshot),
            'funnel_devices' => $this->funnelBy($snapshot, 'funnel_devices', 'deviceCategory', 'قیف خرید در موبایل و کامپیوتر', 'کاربرهای هر مرحله، جدا برای هر دستگاه؛ اگر موبایل زودتر می‌ریزد، تسویه در موبایل مشکل دارد.'),
            'funnel_channels' => $this->funnelBy($snapshot, 'funnel_channels', 'sessionDefaultChannelGroup', 'قیف خرید برای هر کانال', 'کاربرهای هر مرحله برای چهار کانال اصلی؛ کانالی که خوب می‌آورد ولی نمی‌خرد، مخاطب درستی نمی‌آورد.'),
            'top_events' => $this->topEvents($snapshot),
            'site_events' => $this->siteEvents($snapshot),
            'devices' => $this->devices($snapshot),
            'user_types' => $this->userTypes($snapshot),
            'cities' => $this->ranked($snapshot, 'cities', 'city', 'activeUsers', 'شهرها', 'ده شهری که بیشترین کاربر را داشتند.'),
            'platforms' => $this->doughnut($snapshot, 'platforms', 'operatingSystem', 'activeUsers', 'سیستم‌عامل', 'سهم اندروید، iOS، ویندوز و بقیه از کاربرها.'),
            'hours' => $this->hours($snapshot),
            'weekdays' => $this->weekdays($snapshot),
            'filter_types' => $this->doughnut($snapshot, 'filter_types', 'customEvent:filter_type', 'eventCount', 'نوع فیلترها', 'مشتری‌ها بیشتر با کدام فیلتر فهرست را کوچک می‌کنند.', AnalyticsFormat::FILTER_TYPE_LABELS),
            'filter_values' => $this->filterValues($snapshot),
            'search_terms' => $this->ranked($snapshot, 'search_terms', 'searchTerm', 'eventCount', 'عبارت‌های جستجوی سایت', 'ده عبارتی که بیشتر در جستجوی خود هوتانا نوشته شدند.'),
            'methods' => $this->methods($snapshot),
            default => throw new InvalidArgumentException("Unknown Google Analytics chart: {$chart}"),
        };
    }

    /**
     * Daily users, sessions and page views, the comparison period's users dashed underneath.
     *
     * @return Chart
     */
    private function dailyTraffic(AnalyticsSnapshot $snapshot): array
    {
        $current = $this->byDay($snapshot->dataset('daily.current'), $snapshot->getPeriod()->start, $snapshot->getPeriod()->days());
        $baseline = $this->byDay($snapshot->dataset('daily.baseline'), $snapshot->getBaseline()->start, $snapshot->getBaseline()->days());

        return $this->chart('line', 'کاربر، جلسه و بازدید صفحه در هر روز', 'سبز کاربر، آبی جلسه، نارنجی بازدید صفحه (محور راست)؛ خط‌چین خاکستری کاربرهای دورهٔ مقایسه است.', [
            'labels' => array_keys($current),
            'datasets' => [
                ['label' => 'کاربر', 'data' => array_column(array_values($current), 'activeUsers'), 'borderColor' => SearchConsoleCharts::TEAL, 'backgroundColor' => SearchConsoleCharts::TEAL, 'yAxisID' => 'y', 'tension' => 0.3],
                ['label' => 'جلسه', 'data' => array_column(array_values($current), 'sessions'), 'borderColor' => SearchConsoleCharts::PALETTE[2], 'backgroundColor' => SearchConsoleCharts::PALETTE[2], 'yAxisID' => 'y', 'tension' => 0.3],
                ['label' => 'کاربر دورهٔ مقایسه', 'data' => array_column(array_values($baseline), 'activeUsers'), 'borderColor' => SearchConsoleCharts::SLATE, 'backgroundColor' => SearchConsoleCharts::SLATE, 'borderDash' => [6, 4], 'yAxisID' => 'y', 'tension' => 0.3, 'pointRadius' => 0],
                ['label' => 'بازدید صفحه', 'data' => array_column(array_values($current), 'screenPageViews'), 'borderColor' => SearchConsoleCharts::AMBER, 'backgroundColor' => SearchConsoleCharts::AMBER, 'yAxisID' => 'y1', 'tension' => 0.3],
            ],
        ], [
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left', 'title' => ['display' => true, 'text' => 'کاربر و جلسه']],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'بازدید صفحه']],
            ],
        ]);
    }

    /**
     * Daily add-to-carts and purchases as bars, revenue as a line.
     *
     * @return Chart
     */
    private function dailyCommerce(AnalyticsSnapshot $snapshot): array
    {
        $current = $this->byDay($snapshot->dataset('daily.current'), $snapshot->getPeriod()->start, $snapshot->getPeriod()->days());

        return $this->chart('bar', 'سبد، خرید و درآمد در هر روز', 'ستون نارنجی افزودن به سبد، ستون سبز خرید، خط آبی درآمد به تومان (محور راست).', [
            'labels' => array_keys($current),
            'datasets' => [
                ['label' => 'افزودن به سبد', 'data' => array_column(array_values($current), 'addToCarts'), 'backgroundColor' => SearchConsoleCharts::AMBER, 'yAxisID' => 'y'],
                ['label' => 'خرید', 'data' => array_column(array_values($current), 'ecommercePurchases'), 'backgroundColor' => SearchConsoleCharts::TEAL, 'yAxisID' => 'y'],
                ['type' => 'line', 'label' => 'درآمد (تومان)', 'data' => array_column(array_values($current), 'purchaseRevenue'), 'borderColor' => SearchConsoleCharts::PALETTE[2], 'backgroundColor' => SearchConsoleCharts::PALETTE[2], 'yAxisID' => 'y1', 'tension' => 0.3],
            ],
        ], [
            'scales' => [
                'y' => ['beginAtZero' => true, 'position' => 'left', 'ticks' => ['precision' => 0]],
                'y1' => ['beginAtZero' => true, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'تومان']],
            ],
        ]);
    }

    /**
     * Sessions per channel, this period against the comparison period.
     *
     * @return Chart
     */
    private function channels(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('channels'), 'sessions_after', 8);

        return $this->chart('bar', 'جلسه‌ها بر اساس کانال', 'مردم از کجا به هوتانا آمدند؛ سبز این دوره، خاکستری دورهٔ مقایسه.', [
            'labels' => array_map(fn (array $row): string => AnalyticsFormat::channel((string) $row['sessionDefaultChannelGroup']), $rows),
            'datasets' => [
                ['label' => 'این دوره', 'data' => array_column($rows, 'sessions_after'), 'backgroundColor' => SearchConsoleCharts::TEAL],
                ['label' => 'دورهٔ مقایسه', 'data' => array_column($rows, 'sessions_before'), 'backgroundColor' => SearchConsoleCharts::SLATE],
            ],
        ]);
    }

    /**
     * Revenue per channel, or key events while nothing has been bought.
     *
     * @return Chart
     */
    private function channelValue(AnalyticsSnapshot $snapshot): array
    {
        $rows = $snapshot->dataset('channels');
        $metric = array_sum(array_column($rows, 'purchaseRevenue_after')) > 0 ? 'purchaseRevenue_after' : 'engagedSessions_after';
        $rows = array_values(array_filter($this->top($rows, $metric, 8), fn (array $row): bool => $row[$metric] > 0));

        return $this->chart('doughnut', $metric === 'purchaseRevenue_after' ? 'سهم هر کانال از درآمد' : 'سهم هر کانال از جلسه‌های با تعامل', $metric === 'purchaseRevenue_after'
            ? 'درآمد این دوره (تومان) به تفکیک کانال؛ کانالی که بیشترین فروش را می‌آورد ارزش سرمایه‌گذاری بیشتری دارد.'
            : 'هنوز خریدی ثبت نشده؛ تا آن موقع سهم هر کانال از جلسه‌هایی که بازدیدکننده واقعاً با سایت کار کرد.', [
                'labels' => array_map(fn (array $row): string => AnalyticsFormat::channel((string) $row['sessionDefaultChannelGroup']), $rows),
                'datasets' => [['label' => $metric === 'purchaseRevenue_after' ? 'درآمد' : 'جلسهٔ با تعامل', 'data' => array_column($rows, $metric), 'backgroundColor' => array_slice(SearchConsoleCharts::PALETTE, 0, count($rows))]],
            ], self::NO_AXES);
    }

    /**
     * The ten sources and mediums with the most sessions, with their engagement rate.
     *
     * @return Chart
     */
    private function topSources(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('source_medium'), 'sessions', 10);

        return $this->chart('bar', 'منبع و رسانه‌های برتر', 'ده منبع با بیشترین جلسه (مثل google / organic یا instagram.com / referral)؛ نقطهٔ قرمز نرخ تعامل همان منبع.', [
            'labels' => array_column($rows, 'sessionSourceMedium'),
            'datasets' => [
                ['label' => 'جلسه', 'data' => array_column($rows, 'sessions'), 'backgroundColor' => SearchConsoleCharts::TEAL, 'xAxisID' => 'x'],
                ['type' => 'line', 'label' => 'نرخ تعامل (٪)', 'data' => array_map(fn (array $row): float => round((float) $row['engagementRate'] * 100, 1), $rows), 'borderColor' => SearchConsoleCharts::RED, 'backgroundColor' => SearchConsoleCharts::RED, 'showLine' => false, 'pointRadius' => 5, 'xAxisID' => 'x1'],
            ],
        ], ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'position' => 'bottom'], 'x1' => ['min' => 0, 'max' => 100, 'position' => 'top', 'grid' => ['drawOnChartArea' => false]]]]);
    }

    /**
     * The fifteen most viewed pages.
     *
     * @return Chart
     */
    private function topPages(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('pages'), 'screenPageViews_after', 15);

        return $this->chart('bar', 'صفحه‌های پربازدید', 'پانزده صفحه با بیشترین بازدید؛ سبز بازدید صفحه، نارنجی کاربر.', [
            'labels' => array_column($rows, 'pagePath'),
            'datasets' => [
                ['label' => 'بازدید صفحه', 'data' => array_column($rows, 'screenPageViews_after'), 'backgroundColor' => SearchConsoleCharts::TEAL],
                ['label' => 'کاربر', 'data' => array_column($rows, 'activeUsers_after'), 'backgroundColor' => SearchConsoleCharts::AMBER],
            ],
        ], ['indexAxis' => 'y']);
    }

    /**
     * The landing pages with the most sessions and how many of them engaged.
     *
     * @return Chart
     */
    private function landingPages(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('landing_pages'), 'sessions_after', 12);

        return $this->chart('bar', 'صفحه‌های ورود', 'نخستین صفحه‌ای که بازدیدکننده دید؛ ستون جلسه، نقطهٔ قرمز نرخ تعامل. ورودی پرجلسه با تعامل کم یعنی بازدیدکننده آنچه می‌خواست را پیدا نکرد.', [
            'labels' => array_column($rows, 'landingPage'),
            'datasets' => [
                ['label' => 'جلسه', 'data' => array_column($rows, 'sessions_after'), 'backgroundColor' => SearchConsoleCharts::TEAL, 'xAxisID' => 'x'],
                ['type' => 'line', 'label' => 'نرخ تعامل (٪)', 'data' => array_map(fn (array $row): float => round((float) $row['engagementRate_after'] * 100, 1), $rows), 'borderColor' => SearchConsoleCharts::RED, 'backgroundColor' => SearchConsoleCharts::RED, 'showLine' => false, 'pointRadius' => 5, 'xAxisID' => 'x1'],
            ],
        ], ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'position' => 'bottom'], 'x1' => ['min' => 0, 'max' => 100, 'position' => 'top', 'grid' => ['drawOnChartArea' => false]]]]);
    }

    /**
     * The ten most viewed products: viewed, added to cart and bought.
     *
     * @return Chart
     */
    private function topProducts(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('products'), 'itemsViewed', 10);

        return $this->chart('bar', 'محصول‌های پربازدید', 'ده محصولی که بیشتر دیده شدند: سبز دیده‌شدن، نارنجی افزودن به سبد، آبی خرید. محصول پربازدیدی که به سبد نمی‌رود قیمت، عکس یا توضیحش را بررسی کنید.', [
            'labels' => array_map(fn (array $row): string => mb_strimwidth((string) ($row['itemName'] ?: $row['itemId']), 0, 40, '…'), $rows),
            'datasets' => $this->itemDatasets($rows),
        ], ['indexAxis' => 'y']);
    }

    /**
     * @return Chart
     */
    private function items(AnalyticsSnapshot $snapshot, string $dataset, string $dimension, string $heading, string $description): array
    {
        $rows = $this->top($snapshot->dataset($dataset), 'itemsViewed', 10);

        return $this->chart('bar', $heading, $description, [
            'labels' => array_map(fn (array $row): string => (string) ($row[$dimension] ?: 'نامشخص'), $rows),
            'datasets' => $this->itemDatasets($rows),
        ]);
    }

    /**
     * Product views per category.
     *
     * @return Chart
     */
    private function categories(AnalyticsSnapshot $snapshot): array
    {
        $rows = array_values(array_filter($this->top($snapshot->dataset('categories'), 'itemsViewed', 8), fn (array $row): bool => $row['itemsViewed'] > 0));

        return $this->chart('doughnut', 'سهم هر دسته از دیده‌شدن محصول', 'دسته‌های اصلی (پوست، مو، مکمل و …) و سهمشان از دیده‌شدن صفحه‌های محصول.', [
            'labels' => array_map(fn (array $row): string => (string) ($row['itemCategory'] ?: 'نامشخص'), $rows),
            'datasets' => [['label' => 'دیده‌شدن', 'data' => array_column($rows, 'itemsViewed'), 'backgroundColor' => array_slice(SearchConsoleCharts::PALETTE, 0, count($rows))]],
        ], self::NO_AXES);
    }

    /**
     * Products shown and clicked in each product list.
     *
     * @return Chart
     */
    private function lists(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('lists'), 'itemsViewedInList', 10);

        return $this->chart('bar', 'فهرست‌های محصول', 'هر فهرست (مثل category_2 یعنی دستهٔ شمارهٔ ۲) چند بار کالا نشان داد و روی چند تا کلیک شد.', [
            'labels' => array_map(fn (array $row): string => (string) ($row['itemListName'] ?: 'نامشخص'), $rows),
            'datasets' => [
                ['label' => 'نمایش در فهرست', 'data' => array_column($rows, 'itemsViewedInList'), 'backgroundColor' => SearchConsoleCharts::SLATE],
                ['label' => 'کلیک از فهرست', 'data' => array_column($rows, 'itemsClickedInList'), 'backgroundColor' => SearchConsoleCharts::TEAL],
            ],
        ]);
    }

    /**
     * Users at each step of the shopping funnel, this period and the comparison period.
     *
     * @return Chart
     */
    private function funnel(AnalyticsSnapshot $snapshot): array
    {
        $now = array_column($snapshot->dataset('funnel'), 'totalUsers', 'eventName');
        $before = array_column($snapshot->dataset('funnel_baseline'), 'totalUsers', 'eventName');

        return $this->chart('bar', 'قیف خرید', 'چند کاربر به هر مرحله رسیدند، از دیدن فهرست تا خرید؛ سبز این دوره، خاکستری دورهٔ مقایسه. هر مرحله جدا شمرده می‌شود، نه یک مسیر پیوسته.', [
            'labels' => array_map(AnalyticsSiteEvents::label(...), AnalyticsSiteEvents::FUNNEL),
            'datasets' => [
                ['label' => 'این دوره', 'data' => array_map(fn (string $step): int => (int) ($now[$step] ?? 0), AnalyticsSiteEvents::FUNNEL), 'backgroundColor' => SearchConsoleCharts::TEAL],
                ['label' => 'دورهٔ مقایسه', 'data' => array_map(fn (string $step): int => (int) ($before[$step] ?? 0), AnalyticsSiteEvents::FUNNEL), 'backgroundColor' => SearchConsoleCharts::SLATE],
            ],
        ], ['indexAxis' => 'y']);
    }

    /**
     * Users at each funnel step for each value of a breakdown (device, channel).
     *
     * @return Chart
     */
    private function funnelBy(AnalyticsSnapshot $snapshot, string $dataset, string $dimension, string $heading, string $description): array
    {
        $groups = [];

        foreach ($snapshot->dataset($dataset) as $row) {
            $groups[(string) $row[$dimension]][(string) $row['eventName']] = (int) $row['totalUsers'];
        }

        uasort($groups, fn (array $a, array $b): int => array_sum($b) <=> array_sum($a));
        $groups = array_slice($groups, 0, 4, true);
        $label = fn (string $value): string => $dimension === 'deviceCategory' ? AnalyticsFormat::device($value) : AnalyticsFormat::channel($value);

        return $this->chart('bar', $heading, $description, [
            'labels' => array_map(AnalyticsSiteEvents::label(...), AnalyticsSiteEvents::FUNNEL),
            'datasets' => array_map(fn (string $group, array $steps, int $index): array => [
                'label' => $label($group),
                'data' => array_map(fn (string $step): int => $steps[$step] ?? 0, AnalyticsSiteEvents::FUNNEL),
                'backgroundColor' => SearchConsoleCharts::PALETTE[$index % count(SearchConsoleCharts::PALETTE)],
            ], array_keys($groups), $groups, array_keys(array_keys($groups))),
        ]);
    }

    /**
     * The twenty events received most often, against the comparison period.
     *
     * @return Chart
     */
    private function topEvents(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('events'), 'eventCount_after', 20);

        return $this->chart('bar', 'رویدادهای دریافتی', 'بیست رویدادی که GA4 بیشتر دریافت کرد؛ سبز این دوره، خاکستری دورهٔ مقایسه.', [
            'labels' => array_map(fn (array $row): string => (string) $row['eventName'], $rows),
            'datasets' => [
                ['label' => 'این دوره', 'data' => array_column($rows, 'eventCount_after'), 'backgroundColor' => SearchConsoleCharts::TEAL],
                ['label' => 'دورهٔ مقایسه', 'data' => array_column($rows, 'eventCount_before'), 'backgroundColor' => SearchConsoleCharts::SLATE],
            ],
        ], ['indexAxis' => 'y']);
    }

    /**
     * Each of the site's own events with how many arrived; red bars arrived none.
     *
     * @return Chart
     */
    private function siteEvents(AnalyticsSnapshot $snapshot): array
    {
        $received = array_column($snapshot->dataset('events'), 'eventCount_after', 'eventName');
        $events = array_keys(AnalyticsSiteEvents::EVENTS);
        $counts = array_map(fn (string $event): int => (int) ($received[$event] ?? 0), $events);

        return $this->chart('bar', 'رویدادهای سایت هوتانا', 'هر ۱۷ رویدادی که سایت به تگ منیجر می‌فرستد و چندتایش به GA4 رسید؛ ستون قرمز یعنی هیچ‌کدام نرسیده (یا هنوز کسی آن کار را نکرده، یا تگش در GTM نیست).', [
            'labels' => array_map(fn (string $event): string => AnalyticsSiteEvents::EVENTS[$event]['label'], $events),
            'datasets' => [[
                'label' => 'تعداد دریافت‌شده',
                'data' => array_map(fn (int $count): int => max($count, 0), $counts),
                'backgroundColor' => array_map(fn (int $count): string => $count === 0 ? SearchConsoleCharts::RED : SearchConsoleCharts::TEAL, $counts),
            ]],
        ], ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]]);
    }

    /**
     * Users per device.
     *
     * @return Chart
     */
    private function devices(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('devices'), 'activeUsers_after', 5);

        return $this->chart('doughnut', 'دستگاه‌ها', 'سهم موبایل، کامپیوتر و تبلت از کاربرها.', [
            'labels' => array_map(fn (array $row): string => AnalyticsFormat::device((string) $row['deviceCategory']), $rows),
            'datasets' => [['label' => 'کاربر', 'data' => array_column($rows, 'activeUsers_after'), 'backgroundColor' => array_slice(SearchConsoleCharts::PALETTE, 0, count($rows))]],
        ], self::NO_AXES);
    }

    /**
     * New and returning visitors: users and engagement.
     *
     * @return Chart
     */
    private function userTypes(AnalyticsSnapshot $snapshot): array
    {
        $rows = $snapshot->dataset('user_types');

        return $this->chart('bar', 'بازدیدکنندهٔ تازه و برگشتی', 'ستون کاربر، نقطهٔ قرمز نرخ تعامل. برگشتی‌ها معمولاً بیشتر می‌خرند؛ رشدشان یعنی مشتری‌ها راضی‌اند.', [
            'labels' => array_map(fn (array $row): string => AnalyticsFormat::USER_TYPE_LABELS[(string) $row['newVsReturning']] ?? (string) $row['newVsReturning'], $rows),
            'datasets' => [
                ['label' => 'کاربر', 'data' => array_column($rows, 'activeUsers'), 'backgroundColor' => SearchConsoleCharts::TEAL, 'yAxisID' => 'y'],
                ['type' => 'line', 'label' => 'نرخ تعامل (٪)', 'data' => array_map(fn (array $row): float => round((float) $row['engagementRate'] * 100, 1), $rows), 'borderColor' => SearchConsoleCharts::RED, 'backgroundColor' => SearchConsoleCharts::RED, 'showLine' => false, 'pointRadius' => 6, 'yAxisID' => 'y1'],
            ],
        ], ['scales' => ['y' => ['beginAtZero' => true], 'y1' => ['min' => 0, 'max' => 100, 'position' => 'right', 'grid' => ['drawOnChartArea' => false]]]]);
    }

    /**
     * Sessions in each hour of the day (the property's time zone).
     *
     * @return Chart
     */
    private function hours(AnalyticsSnapshot $snapshot): array
    {
        $byHour = array_column($snapshot->dataset('hours'), 'sessions', 'hour');
        $hours = array_map(fn (int $hour): string => sprintf('%02d', $hour), range(0, 23));

        return $this->chart('line', 'ساعت‌های شلوغ', 'جلسه‌ها در هر ساعت روز (به وقت پراپرتی GA4)؛ زمان خوب برای انتشار پست، پیامک و پیشنهاد لحظه‌ای.', [
            'labels' => $hours,
            'datasets' => [['label' => 'جلسه', 'data' => array_map(fn (string $hour): int => (int) ($byHour[$hour] ?? 0), $hours), 'borderColor' => SearchConsoleCharts::TEAL, 'backgroundColor' => SearchConsoleCharts::TEAL, 'tension' => 0.3, 'fill' => false]],
        ], ['scales' => ['y' => ['beginAtZero' => true]]]);
    }

    /**
     * Sessions on each day of the week, Saturday first.
     *
     * @return Chart
     */
    private function weekdays(AnalyticsSnapshot $snapshot): array
    {
        $byDay = array_column($snapshot->dataset('weekdays'), 'sessions', 'dayOfWeek');
        $order = ['6', '0', '1', '2', '3', '4', '5'];

        return $this->chart('bar', 'روزهای هفته', 'جلسه‌ها در هر روز هفته، از شنبه تا جمعه.', [
            'labels' => array_map(fn (string $day): string => AnalyticsFormat::WEEKDAY_LABELS[$day], $order),
            'datasets' => [['label' => 'جلسه', 'data' => array_map(fn (string $day): int => (int) ($byDay[$day] ?? 0), $order), 'backgroundColor' => SearchConsoleCharts::TEAL]],
        ], ['plugins' => ['legend' => ['display' => false]]]);
    }

    /**
     * The ten filter values picked most, with their filter type.
     *
     * @return Chart
     */
    private function filterValues(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('filter_values'), 'eventCount', 10);

        return $this->chart('bar', 'گزینه‌های پرانتخاب فیلتر', 'ده گزینه‌ای که بیشتر انتخاب شد، با نوع فیلترش (مقدار شناسهٔ برند، برچسب یا بازهٔ قیمت است).', [
            'labels' => array_map(fn (array $row): string => (AnalyticsFormat::FILTER_TYPE_LABELS[(string) $row['customEvent:filter_type']] ?? (string) $row['customEvent:filter_type']).': '.$row['customEvent:filter_value'], $rows),
            'datasets' => [['label' => 'انتخاب', 'data' => array_column($rows, 'eventCount'), 'backgroundColor' => SearchConsoleCharts::TEAL]],
        ], ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]]);
    }

    /**
     * Chat channels and login methods.
     *
     * @return Chart
     */
    private function methods(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->top($snapshot->dataset('methods'), 'eventCount', 10);

        return $this->chart('bar', 'گفت‌وگو و ورود', 'گفت‌وگو با داروساز در واتساپ یا تلگرام، و ورود و ثبت‌نام با پیامک.', [
            'labels' => array_map(fn (array $row): string => AnalyticsSiteEvents::label((string) $row['eventName']).' · '.(AnalyticsFormat::METHOD_LABELS[(string) $row['customEvent:method']] ?? (string) $row['customEvent:method']), $rows),
            'datasets' => [['label' => 'تعداد', 'data' => array_column($rows, 'eventCount'), 'backgroundColor' => SearchConsoleCharts::TEAL]],
        ], ['plugins' => ['legend' => ['display' => false]]]);
    }

    /**
     * The top rows of a dataset by one metric as horizontal bars.
     *
     * @return Chart
     */
    private function ranked(AnalyticsSnapshot $snapshot, string $dataset, string $dimension, string $metric, string $heading, string $description): array
    {
        $rows = $this->top($snapshot->dataset($dataset), $metric, 10);

        return $this->chart('bar', $heading, $description, [
            'labels' => array_map(fn (array $row): string => (string) ($row[$dimension] ?: 'نامشخص'), $rows),
            'datasets' => [['label' => $metric === 'eventCount' ? 'تعداد' : 'کاربر', 'data' => array_column($rows, $metric), 'backgroundColor' => SearchConsoleCharts::TEAL]],
        ], ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]]);
    }

    /**
     * The shares of a dataset's top rows by one metric.
     *
     * @param  array<string, string>  $labels
     * @return Chart
     */
    private function doughnut(AnalyticsSnapshot $snapshot, string $dataset, string $dimension, string $metric, string $heading, string $description, array $labels = []): array
    {
        $rows = array_values(array_filter($this->top($snapshot->dataset($dataset), $metric, 8), fn (array $row): bool => $row[$metric] > 0));

        return $this->chart('doughnut', $heading, $description, [
            'labels' => array_map(fn (array $row): string => $labels[(string) $row[$dimension]] ?? ((string) $row[$dimension] ?: 'نامشخص'), $rows),
            'datasets' => [['label' => $metric === 'eventCount' ? 'تعداد' : 'کاربر', 'data' => array_column($rows, $metric), 'backgroundColor' => array_slice(SearchConsoleCharts::PALETTE, 0, count($rows))]],
        ], self::NO_AXES);
    }

    /**
     * Viewed, added to cart and bought, as three bar datasets.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function itemDatasets(array $rows): array
    {
        return [
            ['label' => 'دیده‌شدن', 'data' => array_column($rows, 'itemsViewed'), 'backgroundColor' => SearchConsoleCharts::TEAL],
            ['label' => 'افزودن به سبد', 'data' => array_column($rows, 'itemsAddedToCart'), 'backgroundColor' => SearchConsoleCharts::AMBER],
            ['label' => 'خرید', 'data' => array_column($rows, 'itemsPurchased'), 'backgroundColor' => SearchConsoleCharts::PALETTE[2]],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function top(array $rows, string $metric, int $limit): array
    {
        usort($rows, fn (array $a, array $b): int => ($b[$metric] ?? 0) <=> ($a[$metric] ?? 0));

        return array_slice($rows, 0, $limit);
    }

    /**
     * Every day of the period, Jalali-labelled, with zeros for the days GA4 has no row for.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, array<string, int|float>>
     */
    private function byDay(array $rows, CarbonImmutable $start, int $days): array
    {
        $byDate = array_column($rows, null, 'date');
        $series = [];

        for ($day = 0; $day < $days; $day++) {
            $date = $start->addDays($day);
            $row = $byDate[$date->toDateString()] ?? [];
            $values = [];

            foreach (AnalyticsReport::DAILY_METRICS as $metric) {
                $values[$metric] = $row[$metric] ?? 0;
            }

            // Month and day only while they cannot repeat within the period.
            $series[JalaliDate::format($date, $days > 300 ? 'Y/m/d' : 'm/d')] = $values;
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
