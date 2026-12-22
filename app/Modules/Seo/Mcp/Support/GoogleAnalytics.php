<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Google Analytics 4 for the SEO MCP server (hutana-seo-mcp, phase 3): reports, realtime and key events of the
 * configured property (config services.google_analytics) through the Data and Admin APIs, read-only except for one
 * write: marking events as key events (createKeyEvent, owner 2026-12-12), which needs the account's Editor role. It signs in as a service
 * account (Search Console's unless GA4_CREDENTIALS is set), calls through the logged integration client and caches
 * reports for a while to stay inside Google's quotas; realtime is never cached. Only aggregate dimensions and metrics
 * on the allowlists can be asked for, so no answer holds a visitor's identity. Credentials never appear in an answer;
 * everything Google returns is data.
 */
final class GoogleAnalytics
{
    /** Aggregate dimensions only: no client, user or session ids. */
    public const array DIMENSIONS = [
        'date', 'yearWeek', 'yearMonth', 'dayOfWeek', 'hour',
        'sessionDefaultChannelGroup', 'sessionSource', 'sessionMedium', 'sessionSourceMedium', 'sessionCampaignName',
        'firstUserDefaultChannelGroup', 'landingPage', 'pagePath', 'pageTitle', 'hostName',
        'deviceCategory', 'operatingSystem', 'browser', 'country', 'region', 'city', 'language', 'newVsReturning',
        'eventName', 'isKeyEvent', 'searchTerm', 'itemId', 'itemName', 'itemBrand', 'itemCategory', 'itemCategory2',
        'itemVariant', 'itemListName', 'transactionId',
    ];

    public const array METRICS = [
        'activeUsers', 'totalUsers', 'newUsers', 'sessions', 'engagedSessions', 'engagementRate', 'bounceRate',
        'averageSessionDuration', 'sessionsPerUser', 'screenPageViews', 'screenPageViewsPerSession', 'eventCount',
        'eventCountPerUser', 'keyEvents', 'sessionKeyEventRate', 'userKeyEventRate', 'transactions',
        'ecommercePurchases', 'purchaseRevenue', 'totalRevenue', 'averagePurchaseRevenue', 'addToCarts', 'checkouts',
        'itemsViewed', 'itemsAddedToCart', 'itemsCheckedOut', 'itemsPurchased', 'itemRevenue', 'itemsViewedInList',
        'itemsClickedInList', 'cartToViewRate', 'purchaseToViewRate',
    ];

    public const array REALTIME_DIMENSIONS = ['eventName', 'deviceCategory', 'country', 'city', 'unifiedScreenName', 'minutesAgo'];

    public const array REALTIME_METRICS = ['activeUsers', 'eventCount', 'keyEvents'];

    public const array MATCH_TYPES = ['EXACT', 'CONTAINS', 'BEGINS_WITH', 'ENDS_WITH', 'FULL_REGEXP'];

    public const int MAX_ROWS = 1000;

    public const string CURRENCY_NOTE = 'Amounts are toman sent labelled USD: GA4 has no rial, so read every "$" as toman.';

    private const string SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    private const string EDIT_SCOPE = 'https://www.googleapis.com/auth/analytics.edit';

    private const string DATA_URL = 'https://analyticsdata.googleapis.com/v1beta/properties/';

    private const string ADMIN_URL = 'https://analyticsadmin.googleapis.com/v1beta/properties/';

    private bool $skipsCache = false;

    public static function isConfigured(): bool
    {
        return trim((string) config('services.google_analytics.property_id')) !== '' && self::credentials() !== '';
    }

    /**
     * The same client, asking Google every time: for the marketing panel's «به‌روزرسانی از گوگل», which must not show
     * the MCP tools' cached answers.
     */
    public function fresh(): self
    {
        $fresh = clone $this;
        $fresh->skipsCache = true;

        return $fresh;
    }

    public function propertyId(): string
    {
        return trim((string) config('services.google_analytics.property_id'));
    }

    /**
     * Figures grouped by the dimensions over a period, with the totals of the whole period.
     *
     * @param  list<string>  $dimensions
     * @param  list<string>  $metrics
     * @param  list<array{dimension: string, match_type: string, value: string}>  $filters
     * @return array{rows: list<array<string, mixed>>, totals: array<string, int|float>, row_count: int}
     *
     * @throws SeoProposalRefused
     */
    public function report(array $dimensions, array $metrics, SearchConsolePeriod $period, array $filters = [], ?string $orderBy = null, int $limit = 100): array
    {
        $body = [
            'dateRanges' => [['startDate' => $period->start->toDateString(), 'endDate' => $period->end->toDateString()]],
            'dimensions' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
            'metrics' => array_map(fn (string $name): array => ['name' => $name], $metrics),
            'metricAggregations' => ['TOTAL'],
            'limit' => min($limit, self::MAX_ROWS),
            'orderBys' => [['metric' => ['metricName' => $orderBy ?? $metrics[0]], 'desc' => true]],
            'keepEmptyRows' => false,
        ];

        if ($filters !== []) {
            $body['dimensionFilter'] = ['andGroup' => ['expressions' => array_map(fn (array $filter): array => ['filter' => [
                'fieldName' => $filter['dimension'],
                'stringFilter' => ['matchType' => $filter['match_type'], 'value' => $filter['value'], 'caseSensitive' => false],
            ]], $filters)]];
        }

        $answer = $this->call('runReport', fn (PendingRequest $http): Response => $http->post(self::DATA_URL.$this->propertyId().':runReport', $body), $body);

        return [
            'rows' => self::rows($answer),
            'totals' => self::metricValues($answer, $answer['totals'][0]['metricValues'] ?? []),
            'row_count' => (int) ($answer['rowCount'] ?? 0),
        ];
    }

    /**
     * The last minutes (at most 30) as they happen: never cached.
     *
     * @param  list<string>  $dimensions
     * @param  list<string>  $metrics
     * @return array{rows: list<array<string, mixed>>, totals: array<string, int|float>}
     *
     * @throws SeoProposalRefused
     */
    public function realtime(array $dimensions, array $metrics, int $minutes = 30, int $limit = 100): array
    {
        $body = [
            'dimensions' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
            'metrics' => array_map(fn (string $name): array => ['name' => $name], $metrics),
            'metricAggregations' => ['TOTAL'],
            'minuteRanges' => [['startMinutesAgo' => max(1, $minutes) - 1, 'endMinutesAgo' => 0]],
            'limit' => min($limit, self::MAX_ROWS),
        ];

        $answer = $this->send('runRealtimeReport', fn (PendingRequest $http): Response => $http->withToken($this->accessToken())
            ->post(self::DATA_URL.$this->propertyId().':runRealtimeReport', $body))->json();

        return ['rows' => self::rows((array) $answer), 'totals' => self::metricValues((array) $answer, $answer['totals'][0]['metricValues'] ?? [])];
    }

    /**
     * The events marked as key events in the property (Admin API), by name.
     *
     * @return list<string>
     *
     * @throws SeoProposalRefused
     */
    public function keyEvents(): array
    {
        $url = self::ADMIN_URL.$this->propertyId().'/keyEvents';
        $answer = $this->call('keyEvents.list', fn (PendingRequest $http): Response => $http->get($url, ['pageSize' => 200]), ['url' => $url]);

        return array_values(array_map(fn (array $event): string => (string) ($event['eventName'] ?? ''), $answer['keyEvents'] ?? []));
    }

    /**
     * Marks an event as a key event (a conversion), counted once per event. Answers false when it already was one.
     *
     * @throws SeoProposalRefused
     */
    public function createKeyEvent(string $eventName): bool
    {
        $url = self::ADMIN_URL.$this->propertyId().'/keyEvents';
        $token = $this->accessToken(self::EDIT_SCOPE);
        $response = $this->send('keyEvents.create', fn (PendingRequest $http): Response => $http->withToken($token)->post($url, [
            'eventName' => $eventName,
            'countingMethod' => 'ONCE_PER_EVENT',
        ]), allowConflict: true);
        Cache::forget(self::cacheKey($this->propertyId(), 'keyEvents.list', ['url' => $url]));

        return $response->status() !== 409;
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return list<array<string, mixed>>
     */
    private static function rows(array $answer): array
    {
        $dimensions = array_column($answer['dimensionHeaders'] ?? [], 'name');

        return array_map(function (array $row) use ($answer, $dimensions): array {
            $values = [];

            foreach ($dimensions as $index => $name) {
                $values[$name] = (string) ($row['dimensionValues'][$index]['value'] ?? '');
            }

            return [...$values, ...self::metricValues($answer, $row['metricValues'] ?? [])];
        }, array_values($answer['rows'] ?? []));
    }

    /**
     * Metric values as numbers, keyed by metric name: whole counts stay integers, rates and amounts are rounded.
     *
     * @param  array<string, mixed>  $answer
     * @param  list<array{value?: string}>  $values
     * @return array<string, int|float>
     */
    private static function metricValues(array $answer, array $values): array
    {
        $numbers = [];

        foreach ($answer['metricHeaders'] ?? [] as $index => $header) {
            $value = (string) ($values[$index]['value'] ?? '0');
            $numbers[(string) $header['name']] = ($header['type'] ?? '') === 'TYPE_INTEGER' ? (int) $value : round((float) $value, 4);
        }

        return $numbers;
    }

    /**
     * @param  callable(PendingRequest): Response  $send
     * @param  array<string, mixed>  $cacheKey
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function call(string $operation, callable $send, array $cacheKey): array
    {
        $key = self::cacheKey($this->propertyId(), $operation, $cacheKey);
        $cached = $this->skipsCache ? null : Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $answer = (array) $this->send($operation, fn (PendingRequest $http): Response => $send($http->withToken($this->accessToken())))->json();
        Cache::put($key, $answer, now()->addMinutes(max(1, (int) config('services.google_analytics.cache_minutes'))));

        return $answer;
    }

    /**
     * @param  array<string, mixed>  $cacheKey
     */
    private static function cacheKey(string $propertyId, string $operation, array $cacheKey): string
    {
        return 'seo:ga4:'.$operation.':'.md5((string) json_encode([$propertyId, $cacheKey]));
    }

    /**
     * @throws SeoProposalRefused
     */
    private function accessToken(string $scope = self::SCOPE): string
    {
        if ($this->propertyId() === '') {
            throw new SeoProposalRefused('phase_not_enabled', 'Google Analytics is not connected: set GA4_PROPERTY_ID to the property number on the server.');
        }

        $account = GoogleServiceAccount::from(self::credentials(), self::credentialsSetting(), 'Google Analytics is not connected: set GA4_CREDENTIALS (or GSC_CREDENTIALS) to a service account key on the server.');
        $key = 'seo:ga4:token:'.md5($account->clientEmail.$scope);
        $token = Cache::get($key);

        if (is_string($token)) {
            return $token;
        }

        $assertion = $account->assertion($scope, time());
        $response = $this->send('oauth.token', fn (PendingRequest $http): Response => $http->asForm()->post(GoogleServiceAccount::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]));
        $token = (string) $response->json('access_token');
        Cache::put($key, $token, max(60, (int) $response->json('expires_in', 3600) - 300));

        return $token;
    }

    /**
     * @param  callable(PendingRequest): Response  $send
     *
     * @throws SeoProposalRefused
     */
    private function send(string $operation, callable $send, bool $allowConflict = false): Response
    {
        $http = Http::integration('google_analytics', $operation, redact: ['assertion'])
            ->acceptJson()
            ->timeout((int) config('services.google_analytics.timeout_seconds'))
            ->retry(2, 500, throw: false);
        $proxy = (string) (config('services.google_analytics.proxy') ?: config('services.search_console.proxy'));

        if ($proxy !== '') {
            $http = $http->withOptions(['proxy' => $proxy]);
        }

        try {
            $response = $send($http);
        } catch (ConnectionException) {
            throw new SeoProposalRefused('google_analytics_unreachable', 'Google could not be reached from the server. If Google refuses its address, set GA4_PROXY (or GSC_PROXY).');
        }

        if ($allowConflict && $response->status() === 409) {
            return $response;
        }

        if ($response->failed()) {
            $message = (string) ($response->json('error.message') ?? $response->json('error_description') ?? 'no message');

            throw new SeoProposalRefused('google_analytics_failed', "Google Analytics answered {$response->status()}: {$message} The service account must be a Viewer of property {$this->propertyId()} (an Editor to mark key events), with the Data and Admin APIs enabled in its project.");
        }

        return $response;
    }

    private static function credentials(): string
    {
        return trim((string) (config('services.google_analytics.credentials') ?: config('services.search_console.credentials')));
    }

    private static function credentialsSetting(): string
    {
        return filled(config('services.google_analytics.credentials')) ? 'GA4_CREDENTIALS' : 'GSC_CREDENTIALS';
    }
}
