<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Queries\AnalyticsReport;
use App\Modules\Seo\Support\AnalyticsSiteEvents;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A ready GA4 snapshot of the last 28 days (ending yesterday) against the 28 before, with made-up figures in every
 * report the GA4 pages read (AnalyticsReport::build()).
 *
 * @extends Factory<AnalyticsSnapshot>
 */
final class AnalyticsSnapshotFactory extends Factory
{
    protected $model = AnalyticsSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $period = SearchConsolePeriod::lastDays(28, CarbonImmutable::yesterday()->toDateString());
        $baseline = $period->previous();

        return [
            AnalyticsSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Ready,
            AnalyticsSnapshot::COLUMN_DAYS => 28,
            AnalyticsSnapshot::COLUMN_COMPARE_TO => AnalyticsSnapshot::COMPARE_PREVIOUS,
            AnalyticsSnapshot::COLUMN_PERIOD_START => $period->start->toDateString(),
            AnalyticsSnapshot::COLUMN_PERIOD_END => $period->end->toDateString(),
            AnalyticsSnapshot::COLUMN_BASELINE_START => $baseline->start->toDateString(),
            AnalyticsSnapshot::COLUMN_BASELINE_END => $baseline->end->toDateString(),
            AnalyticsSnapshot::COLUMN_PROPERTY => '569066769',
            AnalyticsSnapshot::COLUMN_DATA => self::sampleData($period, $baseline),
            AnalyticsSnapshot::COLUMN_STARTED_AT => now()->subMinutes(2),
            AnalyticsSnapshot::COLUMN_FINISHED_AT => now(),
        ];
    }

    public function pending(): self
    {
        return $this->state([
            AnalyticsSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Pending,
            AnalyticsSnapshot::COLUMN_PROPERTY => null,
            AnalyticsSnapshot::COLUMN_DATA => null,
            AnalyticsSnapshot::COLUMN_STARTED_AT => null,
            AnalyticsSnapshot::COLUMN_FINISHED_AT => null,
        ]);
    }

    public function failed(string $error = 'گوگل آنالیتیکس خطا داد: Google Analytics answered 403.'): self
    {
        return $this->pending()->state([
            AnalyticsSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Failed,
            AnalyticsSnapshot::COLUMN_ERROR => $error,
            AnalyticsSnapshot::COLUMN_FINISHED_AT => now(),
        ]);
    }

    /**
     * Figures shaped like AnalyticsReport::build(): a small store in its first weeks of tracking.
     *
     * @return array<string, mixed>
     */
    public static function sampleData(SearchConsolePeriod $period, SearchConsolePeriod $baseline): array
    {
        $day = fn (SearchConsolePeriod $range, float $scale): array => array_map(fn (int $index): array => [
            'date' => $range->start->addDays($index)->toDateString(),
            'activeUsers' => (int) round((30 + $index * 2) * $scale),
            'sessions' => (int) round((38 + $index * 2) * $scale),
            'screenPageViews' => (int) round((120 + $index * 6) * $scale),
            'engagementRate' => 0.58,
            'keyEvents' => $index % 9 === 4 ? 1 : 0,
            'ecommercePurchases' => $index % 9 === 4 ? 1 : 0,
            'purchaseRevenue' => $index % 9 === 4 ? 1450000 : 0,
            'addToCarts' => (int) round((4 + $index % 5) * $scale),
        ], range(0, $range->days() - 1));
        $events = [
            ['page_view', 3400, 900, 2100], ['session_start', 1300, 900, 800], ['user_engagement', 2200, 700, 1300],
            ['view_item_list', 820, 410, 0], ['select_item', 260, 180, 0], ['filter_list', 140, 70, 0],
            ['view_item', 610, 330, 0], ['add_to_cart', 96, 61, 0], ['view_cart', 70, 48, 0], ['remove_from_cart', 21, 15, 0],
            ['begin_checkout', 31, 25, 0], ['add_shipping_info', 19, 16, 0], ['add_payment_info', 12, 11, 0], ['purchase', 3, 3, 0],
            ['pharmacist_chat', 14, 12, 0], ['login', 22, 20, 0],
        ];
        $funnel = array_values(array_filter($events, fn (array $event): bool => in_array($event[0], ['view_item_list', 'select_item', 'view_item', 'add_to_cart', 'view_cart', 'begin_checkout', 'add_shipping_info', 'add_payment_info', 'purchase'], true)));
        $funnelRows = fn (float $scale): array => array_map(fn (array $event): array => ['eventName' => $event[0], 'eventCount' => (int) round($event[1] * $scale), 'totalUsers' => (int) round($event[2] * $scale)], $funnel);
        $item = fn (string $key, string $value, int $views, int $carts, int $purchases, int $revenue): array => [$key => $value, 'itemsViewed' => $views, 'itemsAddedToCart' => $carts, 'itemsCheckedOut' => (int) ceil($carts / 2), 'itemsPurchased' => $purchases, 'itemRevenue' => $revenue];

        return [
            'property' => '569066769',
            'totals' => [
                'current' => ['activeUsers' => 940, 'newUsers' => 720, 'sessions' => 1300, 'engagedSessions' => 760, 'engagementRate' => 0.5846, 'averageSessionDuration' => 96.4, 'screenPageViews' => 3400, 'eventCount' => 9600, 'keyEvents' => 3, 'sessionKeyEventRate' => 0.0023, 'totalUsers' => 960, 'ecommercePurchases' => 3, 'purchaseRevenue' => 4350000, 'averagePurchaseRevenue' => 1450000, 'addToCarts' => 96, 'checkouts' => 31, 'itemsViewed' => 610, 'itemsPurchased' => 4],
                'baseline' => ['activeUsers' => 0, 'newUsers' => 0, 'sessions' => 0, 'engagedSessions' => 0, 'engagementRate' => 0, 'averageSessionDuration' => 0, 'screenPageViews' => 0, 'eventCount' => 0, 'keyEvents' => 0, 'sessionKeyEventRate' => 0, 'totalUsers' => 0, 'ecommercePurchases' => 0, 'purchaseRevenue' => 0, 'averagePurchaseRevenue' => 0, 'addToCarts' => 0, 'checkouts' => 0, 'itemsViewed' => 0, 'itemsPurchased' => 0],
            ],
            'daily' => ['current' => $day($period, 1.0), 'baseline' => $day($baseline, 0.0)],
            'channels' => AnalyticsReport::merge('sessionDefaultChannelGroup', AnalyticsReport::SESSION_METRICS, [], [
                ['sessionDefaultChannelGroup' => 'Organic Search', 'sessions' => 640, 'activeUsers' => 470, 'engagedSessions' => 410, 'engagementRate' => 0.64, 'keyEvents' => 2, 'sessionKeyEventRate' => 0.0031, 'ecommercePurchases' => 2, 'purchaseRevenue' => 2900000],
                ['sessionDefaultChannelGroup' => 'Direct', 'sessions' => 420, 'activeUsers' => 300, 'engagedSessions' => 220, 'engagementRate' => 0.52, 'keyEvents' => 1, 'sessionKeyEventRate' => 0.0024, 'ecommercePurchases' => 1, 'purchaseRevenue' => 1450000],
                ['sessionDefaultChannelGroup' => 'Organic Social', 'sessions' => 240, 'activeUsers' => 170, 'engagedSessions' => 130, 'engagementRate' => 0.54, 'keyEvents' => 0, 'sessionKeyEventRate' => 0, 'ecommercePurchases' => 0, 'purchaseRevenue' => 0],
            ]),
            'source_medium' => [
                ['sessionSourceMedium' => 'google / organic', 'sessions' => 630, 'activeUsers' => 465, 'engagementRate' => 0.64, 'keyEvents' => 2, 'ecommercePurchases' => 2, 'purchaseRevenue' => 2900000],
                ['sessionSourceMedium' => '(direct) / (none)', 'sessions' => 420, 'activeUsers' => 300, 'engagementRate' => 0.52, 'keyEvents' => 1, 'ecommercePurchases' => 1, 'purchaseRevenue' => 1450000],
                ['sessionSourceMedium' => 'instagram.com / referral', 'sessions' => 240, 'activeUsers' => 170, 'engagementRate' => 0.54, 'keyEvents' => 0, 'ecommercePurchases' => 0, 'purchaseRevenue' => 0],
            ],
            'campaigns' => [['sessionCampaignName' => '(organic)', 'sessions' => 640, 'activeUsers' => 470, 'keyEvents' => 2, 'ecommercePurchases' => 2, 'purchaseRevenue' => 2900000]],
            'landing_pages' => AnalyticsReport::merge('landingPage', ['sessions', 'activeUsers', 'engagementRate', 'bounceRate', 'keyEvents', 'ecommercePurchases', 'purchaseRevenue'], [], [
                ['landingPage' => '/', 'sessions' => 520, 'activeUsers' => 400, 'engagementRate' => 0.61, 'bounceRate' => 0.39, 'keyEvents' => 1, 'ecommercePurchases' => 1, 'purchaseRevenue' => 1450000],
                ['landingPage' => '/brands/giulietta-osti', 'sessions' => 210, 'activeUsers' => 160, 'engagementRate' => 0.71, 'bounceRate' => 0.29, 'keyEvents' => 2, 'ecommercePurchases' => 2, 'purchaseRevenue' => 2900000],
                ['landingPage' => '/categories/skin-care', 'sessions' => 140, 'activeUsers' => 110, 'engagementRate' => 0.22, 'bounceRate' => 0.78, 'keyEvents' => 0, 'ecommercePurchases' => 0, 'purchaseRevenue' => 0],
            ]),
            'pages' => AnalyticsReport::merge('pagePath', ['screenPageViews', 'activeUsers', 'eventCount', 'keyEvents'], [], [
                ['pagePath' => '/', 'screenPageViews' => 900, 'activeUsers' => 520, 'eventCount' => 2100, 'keyEvents' => 0],
                ['pagePath' => '/categories/skin-care', 'screenPageViews' => 420, 'activeUsers' => 260, 'eventCount' => 1300, 'keyEvents' => 0],
                ['pagePath' => '/cart', 'screenPageViews' => 80, 'activeUsers' => 52, 'eventCount' => 240, 'keyEvents' => 0],
            ]),
            'devices' => AnalyticsReport::merge('deviceCategory', ['activeUsers', 'sessions', 'engagementRate', 'keyEvents', 'ecommercePurchases', 'purchaseRevenue'], [], [
                ['deviceCategory' => 'mobile', 'activeUsers' => 720, 'sessions' => 1010, 'engagementRate' => 0.55, 'keyEvents' => 2, 'ecommercePurchases' => 2, 'purchaseRevenue' => 2900000],
                ['deviceCategory' => 'desktop', 'activeUsers' => 220, 'sessions' => 290, 'engagementRate' => 0.69, 'keyEvents' => 1, 'ecommercePurchases' => 1, 'purchaseRevenue' => 1450000],
            ]),
            'user_types' => [
                ['newVsReturning' => 'new', 'activeUsers' => 720, 'sessions' => 820, 'engagementRate' => 0.51, 'ecommercePurchases' => 1, 'purchaseRevenue' => 1450000],
                ['newVsReturning' => 'returning', 'activeUsers' => 220, 'sessions' => 480, 'engagementRate' => 0.7, 'ecommercePurchases' => 2, 'purchaseRevenue' => 2900000],
            ],
            'cities' => [['city' => 'Tehran', 'activeUsers' => 510, 'sessions' => 700, 'engagementRate' => 0.6, 'purchaseRevenue' => 2900000], ['city' => 'Isfahan', 'activeUsers' => 90, 'sessions' => 120, 'engagementRate' => 0.55, 'purchaseRevenue' => 1450000]],
            'countries' => [['country' => 'Iran', 'activeUsers' => 900, 'sessions' => 1250], ['country' => 'Germany', 'activeUsers' => 40, 'sessions' => 50]],
            'platforms' => [['operatingSystem' => 'Android', 'activeUsers' => 560, 'sessions' => 780], ['operatingSystem' => 'iOS', 'activeUsers' => 160, 'sessions' => 230], ['operatingSystem' => 'Windows', 'activeUsers' => 220, 'sessions' => 290]],
            'browsers' => [['browser' => 'Chrome', 'activeUsers' => 700, 'sessions' => 980], ['browser' => 'Safari', 'activeUsers' => 160, 'sessions' => 230]],
            'hours' => array_map(fn (int $hour): array => ['hour' => sprintf('%02d', $hour), 'sessions' => 20 + ($hour > 18 ? 60 : $hour * 2), 'activeUsers' => 15 + ($hour > 18 ? 45 : $hour)], range(0, 23)),
            'weekdays' => array_map(fn (int $day): array => ['dayOfWeek' => (string) $day, 'sessions' => 160 + $day * 10, 'activeUsers' => 120 + $day * 8, 'purchaseRevenue' => $day === 5 ? 2900000 : 0], range(0, 6)),
            'events' => array_map(fn (array $row): array => [...$row, 'origin' => AnalyticsSiteEvents::origin((string) $row['eventName'])], AnalyticsReport::merge(
                'eventName',
                ['eventCount', 'totalUsers', 'eventCountPerUser'],
                array_map(fn (array $event): array => ['eventName' => $event[0], 'eventCount' => $event[3], 'totalUsers' => (int) round($event[3] / 3), 'eventCountPerUser' => 3.0], array_filter($events, fn (array $event): bool => $event[3] > 0)),
                array_map(fn (array $event): array => ['eventName' => $event[0], 'eventCount' => $event[1], 'totalUsers' => $event[2], 'eventCountPerUser' => round($event[1] / $event[2], 2)], $events),
            )),
            'products' => [
                [...$item('itemId', 'REP-000068-01', 210, 30, 1, 450000), 'itemName' => 'لوسیون روشن کننده بدن و بیکینی رپلر'],
                [...$item('itemId', 'GIU-000012-01', 180, 24, 2, 2900000), 'itemName' => 'ماسک مو B5 جولیتا اُستی'],
                [...$item('itemId', 'FLU-000069-01', 140, 0, 0, 0), 'itemName' => 'ژل ماسک آبرسان فلوبیون'],
            ],
            'brands' => [$item('itemBrand', 'جولیتا اُستی', 300, 40, 2, 2900000), $item('itemBrand', 'رپلر', 210, 30, 1, 450000), $item('itemBrand', 'فلوبیون', 140, 2, 0, 0)],
            'categories' => [$item('itemCategory', 'مو', 300, 40, 2, 2900000), $item('itemCategory', 'پوست', 350, 32, 1, 450000)],
            'lists' => [['itemListName' => 'category_2', 'itemsViewedInList' => 3200, 'itemsClickedInList' => 160], ['itemListName' => 'brand_5', 'itemsViewedInList' => 900, 'itemsClickedInList' => 80]],
            'transactions' => [['transactionId' => 'HT-1001', 'purchaseRevenue' => 1450000, 'itemsPurchased' => 1], ['transactionId' => 'HT-1002', 'purchaseRevenue' => 2900000, 'itemsPurchased' => 3]],
            'funnel' => $funnelRows(1.0),
            'funnel_baseline' => [],
            'funnel_devices' => [
                ...array_map(fn (array $row): array => [...$row, 'deviceCategory' => 'mobile', 'eventCount' => (int) round($row['eventCount'] * 0.75), 'totalUsers' => (int) round($row['totalUsers'] * 0.75)], $funnelRows(1.0)),
                ...array_map(fn (array $row): array => [...$row, 'deviceCategory' => 'desktop', 'eventCount' => (int) round($row['eventCount'] * 0.25), 'totalUsers' => (int) round($row['totalUsers'] * 0.25)], $funnelRows(1.0)),
            ],
            'funnel_channels' => array_map(fn (array $row): array => [...$row, 'sessionDefaultChannelGroup' => 'Organic Search'], $funnelRows(0.5)),
            'search_terms' => [['searchTerm' => 'ضد آفتاب', 'eventCount' => 14, 'totalUsers' => 11], ['searchTerm' => 'شامپو ضد ریزش', 'eventCount' => 9, 'totalUsers' => 8]],
            'key_events' => ['purchase'],
            'filter_types' => [['customEvent:filter_type' => 'brand', 'eventCount' => 90, 'totalUsers' => 50], ['customEvent:filter_type' => 'price', 'eventCount' => 50, 'totalUsers' => 30]],
            'filter_values' => [['customEvent:filter_type' => 'brand', 'customEvent:filter_value' => '5', 'eventCount' => 40, 'totalUsers' => 25]],
            'filter_lists' => [['customEvent:item_list_id' => 'category_2', 'eventCount' => 80, 'totalUsers' => 44]],
            'methods' => [['eventName' => 'pharmacist_chat', 'customEvent:method' => 'whatsapp', 'eventCount' => 10, 'totalUsers' => 9], ['eventName' => 'login', 'customEvent:method' => 'sms', 'eventCount' => 22, 'totalUsers' => 20]],
            'gaps' => [],
        ];
    }
}
