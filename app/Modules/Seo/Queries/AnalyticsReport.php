<?php

declare(strict_types=1);

namespace App\Modules\Seo\Queries;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use App\Modules\Seo\Support\AnalyticsSiteEvents;

/**
 * Everything the GA4 pages of the marketing panel («بازاریابی») show, fetched fresh from Google Analytics 4 for one
 * period and its comparison period: totals, days, channels, sources and campaigns, pages and landing pages, devices,
 * visitor types, places, platforms, hours, every event with the key events, products, brands, categories and lists,
 * orders, the shopping funnel (overall, by device and by channel), site search terms, and the custom parameters of
 * Hutana's own events (filters, chat and login method). Figures are kept as GA4 gave them (amounts toman labelled USD);
 * the panel interprets them (AnalyticsFindings). A report that needs a custom dimension not yet registered in GA4 is
 * left out and named in `gaps`; any other refusal fails the whole snapshot.
 */
final readonly class AnalyticsReport
{
    /** Traffic totals (GA4 answers at most ten metrics per report). */
    public const array TRAFFIC_METRICS = ['activeUsers', 'newUsers', 'sessions', 'engagedSessions', 'engagementRate', 'averageSessionDuration', 'screenPageViews', 'eventCount', 'keyEvents', 'sessionKeyEventRate'];

    public const array COMMERCE_METRICS = ['totalUsers', 'ecommercePurchases', 'purchaseRevenue', 'averagePurchaseRevenue', 'addToCarts', 'checkouts', 'itemsViewed', 'itemsPurchased'];

    public const array DAILY_METRICS = ['activeUsers', 'sessions', 'screenPageViews', 'engagementRate', 'keyEvents', 'ecommercePurchases', 'purchaseRevenue', 'addToCarts'];

    public const array SESSION_METRICS = ['sessions', 'activeUsers', 'engagedSessions', 'engagementRate', 'keyEvents', 'sessionKeyEventRate', 'ecommercePurchases', 'purchaseRevenue'];

    public const array ITEM_METRICS = ['itemsViewed', 'itemsAddedToCart', 'itemsCheckedOut', 'itemsPurchased', 'itemRevenue'];

    public const array EVENT_METRICS = ['eventCount', 'totalUsers'];

    private const int LIMIT = 500;

    public function __construct(private GoogleAnalytics $analytics) {}

    /**
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused when GA4 is not connected or answers with an error
     */
    public function build(SearchConsolePeriod $current, SearchConsolePeriod $baseline): array
    {
        $ga = $this->analytics->fresh();
        $rows = fn (array $dimensions, array $metrics, SearchConsolePeriod $period, array $filters = [], int $limit = self::LIMIT): array => $ga->report(array_values($dimensions), array_values($metrics), $period, array_values($filters), limit: $limit)['rows'];
        $compared = fn (string $dimension, array $metrics, int $limit = self::LIMIT): array => self::merge($dimension, $metrics, $rows([$dimension], $metrics, $baseline, [], $limit), $rows([$dimension], $metrics, $current, [], $limit));
        $funnelFilter = [['dimension' => 'eventName', 'match_type' => 'FULL_REGEXP', 'value' => implode('|', AnalyticsSiteEvents::FUNNEL)]];
        $gaps = [];

        $data = [
            'property' => $ga->propertyId(),
            'totals' => ['current' => $this->totals($ga, $current), 'baseline' => $this->totals($ga, $baseline)],
            'daily' => ['current' => $this->days($rows(['date'], self::DAILY_METRICS, $current, [], 1000)), 'baseline' => $this->days($rows(['date'], self::DAILY_METRICS, $baseline, [], 1000))],
            'channels' => $compared('sessionDefaultChannelGroup', self::SESSION_METRICS),
            'source_medium' => $rows(['sessionSourceMedium'], ['sessions', 'activeUsers', 'engagementRate', 'keyEvents', 'ecommercePurchases', 'purchaseRevenue'], $current),
            'campaigns' => $rows(['sessionCampaignName'], ['sessions', 'activeUsers', 'keyEvents', 'ecommercePurchases', 'purchaseRevenue'], $current),
            'landing_pages' => $compared('landingPage', ['sessions', 'activeUsers', 'engagementRate', 'bounceRate', 'keyEvents', 'ecommercePurchases', 'purchaseRevenue']),
            'pages' => $compared('pagePath', ['screenPageViews', 'activeUsers', 'eventCount', 'keyEvents']),
            'devices' => $compared('deviceCategory', ['activeUsers', 'sessions', 'engagementRate', 'keyEvents', 'ecommercePurchases', 'purchaseRevenue']),
            'user_types' => $rows(['newVsReturning'], ['activeUsers', 'sessions', 'engagementRate', 'ecommercePurchases', 'purchaseRevenue'], $current),
            'cities' => $rows(['city'], ['activeUsers', 'sessions', 'engagementRate', 'purchaseRevenue'], $current, [], 200),
            'countries' => $rows(['country'], ['activeUsers', 'sessions'], $current, [], 100),
            'platforms' => $rows(['operatingSystem'], ['activeUsers', 'sessions'], $current, [], 50),
            'browsers' => $rows(['browser'], ['activeUsers', 'sessions'], $current, [], 50),
            'hours' => $rows(['hour'], ['sessions', 'activeUsers'], $current, [], 24),
            'weekdays' => $rows(['dayOfWeek'], ['sessions', 'activeUsers', 'purchaseRevenue'], $current, [], 7),
            'events' => array_map(fn (array $row): array => [...$row, 'origin' => AnalyticsSiteEvents::origin((string) $row['eventName'])], $compared('eventName', [...self::EVENT_METRICS, 'eventCountPerUser'])),
            'products' => $rows(['itemId', 'itemName'], self::ITEM_METRICS, $current),
            'brands' => $rows(['itemBrand'], self::ITEM_METRICS, $current),
            'categories' => $rows(['itemCategory'], self::ITEM_METRICS, $current),
            'lists' => $rows(['itemListName'], ['itemsViewedInList', 'itemsClickedInList'], $current),
            'transactions' => $rows(['transactionId'], ['purchaseRevenue', 'itemsPurchased'], $current, [], 200),
            'funnel' => $rows(['eventName'], self::EVENT_METRICS, $current, $funnelFilter, 50),
            'funnel_baseline' => $rows(['eventName'], self::EVENT_METRICS, $baseline, $funnelFilter, 50),
            'funnel_devices' => $rows(['eventName', 'deviceCategory'], self::EVENT_METRICS, $current, $funnelFilter, 200),
            'funnel_channels' => $rows(['eventName', 'sessionDefaultChannelGroup'], self::EVENT_METRICS, $current, $funnelFilter, 300),
            'search_terms' => $rows(['searchTerm'], ['eventCount', 'totalUsers'], $current, [['dimension' => 'eventName', 'match_type' => 'EXACT', 'value' => 'view_search_results']], 200),
            'key_events' => $this->optional(fn (): array => $ga->keyEvents(), 'key_events', $gaps),
            'filter_types' => $this->optional(fn (): array => $rows(['customEvent:filter_type'], self::EVENT_METRICS, $current, self::eventIs('filter_list'), 50), 'filter_types', $gaps),
            'filter_values' => $this->optional(fn (): array => $rows(['customEvent:filter_type', 'customEvent:filter_value'], self::EVENT_METRICS, $current, self::eventIs('filter_list'), 200), 'filter_values', $gaps),
            'filter_lists' => $this->optional(fn (): array => $rows(['customEvent:item_list_id'], self::EVENT_METRICS, $current, self::eventIs('filter_list'), 100), 'filter_lists', $gaps),
            'methods' => $this->optional(fn (): array => $rows(['eventName', 'customEvent:method'], self::EVENT_METRICS, $current, [['dimension' => 'eventName', 'match_type' => 'FULL_REGEXP', 'value' => 'pharmacist_chat|login|sign_up']], 50), 'methods', $gaps),
        ];

        return [...$data, 'gaps' => $gaps];
    }

    /**
     * Rows of the comparison period and of this period joined on a dimension: each metric as `<metric>_before`,
     * `<metric>_after`, `<metric>_change` and, for counts, `<metric>_change_percent`.
     *
     * @param  array<string>  $metrics
     * @param  array<array<string, mixed>>  $baselineRows
     * @param  array<array<string, mixed>>  $currentRows
     * @return list<array<string, mixed>>
     */
    public static function merge(string $dimension, array $metrics, array $baselineRows, array $currentRows): array
    {
        $before = array_column($baselineRows, null, $dimension);
        $after = array_column($currentRows, null, $dimension);
        $compared = [];

        foreach (array_keys($after + $before) as $value) {
            $row = [$dimension => (string) $value];

            foreach ($metrics as $metric) {
                $old = $before[$value][$metric] ?? 0;
                $new = $after[$value][$metric] ?? 0;
                $row[$metric.'_before'] = $old;
                $row[$metric.'_after'] = $new;
                $row[$metric.'_change'] = is_float($new) || is_float($old) ? round((float) $new - (float) $old, 4) : $new - $old;
                $row[$metric.'_change_percent'] = (float) $old === 0.0 ? null : round(((float) $new - (float) $old) / (float) $old * 100, 1);
            }

            $compared[] = $row;
        }

        return $compared;
    }

    /**
     * @return array<string, int|float>
     *
     * @throws SeoProposalRefused
     */
    private function totals(GoogleAnalytics $ga, SearchConsolePeriod $period): array
    {
        return [
            ...$ga->report([], self::TRAFFIC_METRICS, $period)['totals'],
            ...$ga->report([], self::COMMERCE_METRICS, $period)['totals'],
        ];
    }

    /**
     * GA4's YYYYMMDD dates as YYYY-MM-DD, oldest first.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function days(array $rows): array
    {
        $rows = array_map(function (array $row): array {
            $date = (string) $row['date'];

            return [...$row, 'date' => strlen($date) === 8 ? substr($date, 0, 4).'-'.substr($date, 4, 2).'-'.substr($date, 6, 2) : $date];
        }, $rows);
        usort($rows, fn (array $a, array $b): int => strcmp((string) $a['date'], (string) $b['date']));

        return $rows;
    }

    /**
     * A report that needs something GA4 may not have yet (a custom dimension, the Admin API): its rows, or an empty
     * list with the reason kept in `gaps`.
     *
     * @param  callable(): list<mixed>  $fetch
     * @param  array<string, string>  $gaps
     * @return list<mixed>
     */
    private function optional(callable $fetch, string $key, array &$gaps): array
    {
        try {
            return $fetch();
        } catch (SeoProposalRefused $refused) {
            if ($refused->reason === 'phase_not_enabled' || $refused->reason === 'google_analytics_unreachable') {
                throw $refused;
            }

            $gaps[$key] = str_starts_with($key, 'filter') || $key === 'methods'
                ? 'بُعد سفارشی این گزارش هنوز در GA4 ثبت نشده (Admin → Custom definitions، Scope: Event). پس از ثبت، از همان روز پر می‌شود.'
                : 'گوگل این بخش را نداد: '.$refused->getMessage();

            return [];
        }
    }

    /**
     * @return list<array{dimension: string, match_type: string, value: string}>
     */
    private static function eventIs(string $event): array
    {
        return [['dimension' => 'eventName', 'match_type' => 'EXACT', 'value' => $event]];
    }
}
