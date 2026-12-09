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
 * Read-only Google Search Console for the SEO MCP server (hutana-seo-mcp, phase 3): search analytics, URL inspection
 * and sitemaps of the configured property (config services.search_console). It signs in as a service account with a
 * JWT signed by PHP's openssl, calls through the logged integration client, and caches every answer for a while to
 * stay inside Google's quotas. Credentials never appear in an answer; everything Google returns is data.
 */
final class SearchConsole
{
    public const array DIMENSIONS = ['query', 'page', 'country', 'device', 'date'];

    public const array OPERATORS = ['equals', 'notEquals', 'contains', 'notContains', 'includingRegex', 'excludingRegex'];

    public const int MAX_ROWS = 25000;

    private const string SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const string WEBMASTERS_URL = 'https://www.googleapis.com/webmasters/v3/sites/';

    private const string INSPECTION_URL = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';

    /** True when every answer is asked of Google again instead of read from the cache (the panel's refresh). */
    private bool $skipsCache = false;

    /**
     * A copy that asks Google again for every answer and caches the new one: «به‌روزرسانی از گوگل» in the marketing panel.
     */
    public function fresh(): self
    {
        $fresh = clone $this;
        $fresh->skipsCache = true;

        return $fresh;
    }

    public function property(): string
    {
        return (string) config('services.search_console.property');
    }

    /**
     * Clicks, impressions, CTR and average position grouped by the dimensions, most clicks first.
     *
     * @param  list<string>  $dimensions
     * @param  list<array{dimension: string, operator: string, expression: string}>  $filters
     * @return list<array<string, mixed>> one row per group: each dimension's value (plus `path` with `page`), clicks, impressions, ctr, position
     *
     * @throws SeoProposalRefused
     */
    public function rows(array $dimensions, SearchConsolePeriod $period, array $filters = [], int $limit = 1000, string $searchType = 'web'): array
    {
        $body = [
            'startDate' => $period->start->toDateString(),
            'endDate' => $period->end->toDateString(),
            'dimensions' => $dimensions,
            'type' => $searchType,
            'dataState' => 'final',
        ];

        if ($filters !== []) {
            $body['dimensionFilterGroups'] = [['groupType' => 'and', 'filters' => $filters]];
        }

        $rows = [];

        // Google answers at most MAX_ROWS rows a request: ask for the next ones from startRow until a short page.
        do {
            $page = [...$body, 'rowLimit' => min($limit - count($rows), self::MAX_ROWS), 'startRow' => count($rows)];
            $answer = $this->call('searchanalytics.query', fn (PendingRequest $http): Response => $http->post(self::WEBMASTERS_URL.rawurlencode($this->property()).'/searchAnalytics/query', $page), $page);
            $received = array_values($answer['rows'] ?? []);
            array_push($rows, ...$received);
        } while (count($received) === $page['rowLimit'] && count($rows) < $limit);

        return array_map(function (array $row) use ($dimensions): array {
            $values = [];

            foreach ($dimensions as $index => $dimension) {
                $value = (string) ($row['keys'][$index] ?? '');
                $values[$dimension] = $value;

                if ($dimension === 'page') {
                    $values['path'] = self::path($value);
                }
            }

            return [
                ...$values,
                'clicks' => (int) ($row['clicks'] ?? 0),
                'impressions' => (int) ($row['impressions'] ?? 0),
                'ctr' => round((float) ($row['ctr'] ?? 0), 4),
                'position' => round((float) ($row['position'] ?? 0), 1),
            ];
        }, $rows);
    }

    /**
     * One dimension's figures in two periods side by side, for every value seen in either.
     *
     * @return list<array<string, mixed>> the value (plus `path` for pages), then before, after and change of clicks, impressions, ctr and position
     *
     * @throws SeoProposalRefused
     */
    public function compare(string $dimension, SearchConsolePeriod $current, SearchConsolePeriod $baseline, int $limit = self::MAX_ROWS): array
    {
        return $this->merge($dimension, $this->rows([$dimension], $baseline, limit: $limit), $this->rows([$dimension], $current, limit: $limit));
    }

    /**
     * Rows of one dimension from two periods side by side, as compare() returns them.
     *
     * @param  list<array<string, mixed>>  $baselineRows
     * @param  list<array<string, mixed>>  $currentRows
     * @return list<array<string, mixed>>
     */
    public function merge(string $dimension, array $baselineRows, array $currentRows): array
    {
        $before = array_column($baselineRows, null, $dimension);
        $after = array_column($currentRows, null, $dimension);
        $compared = [];

        foreach (array_keys($before + $after) as $value) {
            $old = $before[$value] ?? ['clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => null];
            $new = $after[$value] ?? ['clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => null];
            $row = [$dimension => (string) $value];

            if ($dimension === 'page') {
                $row['path'] = self::path((string) $value);
            }

            foreach (['clicks', 'impressions'] as $metric) {
                $row[$metric.'_before'] = $old[$metric];
                $row[$metric.'_after'] = $new[$metric];
                $row[$metric.'_change'] = $new[$metric] - $old[$metric];
                $row[$metric.'_change_percent'] = $old[$metric] === 0 ? null : round(($new[$metric] - $old[$metric]) / $old[$metric] * 100, 1);
            }

            $row['ctr_before'] = $old['ctr'];
            $row['ctr_after'] = $new['ctr'];
            $row['position_before'] = $old['position'];
            $row['position_after'] = $new['position'];
            $row['position_change'] = $old['position'] === null || $new['position'] === null ? null : round($new['position'] - $old['position'], 1);
            $compared[] = $row;
        }

        return $compared;
    }

    /**
     * Google's index view of one address on the property (the URL Inspection API).
     *
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    public function inspect(string $url): array
    {
        $body = ['inspectionUrl' => $url, 'siteUrl' => $this->property(), 'languageCode' => 'en-US'];

        return $this->call('url_inspection', fn (PendingRequest $http): Response => $http->post(self::INSPECTION_URL, $body), $body)['inspectionResult'] ?? [];
    }

    /**
     * The sitemaps submitted for the property.
     *
     * @return list<array<string, mixed>>
     *
     * @throws SeoProposalRefused
     */
    public function sitemaps(): array
    {
        $url = self::WEBMASTERS_URL.rawurlencode($this->property()).'/sitemaps';

        return array_values($this->call('sitemaps.list', fn (PendingRequest $http): Response => $http->get($url), ['url' => $url])['sitemap'] ?? []);
    }

    /**
     * The site path of an address on hutana.ir (with or without www.), or null for another host.
     */
    public static function path(string $url): ?string
    {
        $host = preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST));
        $ownHost = preg_replace('/^www\./', '', (string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $siteHost = preg_replace('/^(sc-domain:|https?:\/\/)(www\.)?/', '', rtrim((string) config('services.search_console.property'), '/'));

        if ($host === '' || ! in_array($host, [$ownHost, $siteHost], true)) {
            return null;
        }

        return rawurldecode((string) (parse_url($url, PHP_URL_PATH) ?: '/'));
    }

    /**
     * The full address Google knows for a site path, on the property's host.
     */
    public function url(string $path): string
    {
        $property = $this->property();
        $base = str_starts_with($property, 'sc-domain:') ? 'https://'.substr($property, strlen('sc-domain:')) : rtrim($property, '/');

        return $base.$path;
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
        $key = 'seo:gsc:'.$operation.':'.md5((string) json_encode([$this->property(), $cacheKey]));
        $cached = $this->skipsCache ? null : Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $response = $this->send($operation, fn (PendingRequest $http): Response => $send($http->withToken($this->accessToken())));
        $answer = (array) $response->json();
        Cache::put($key, $answer, now()->addMinutes(max(1, (int) config('services.search_console.cache_minutes'))));

        return $answer;
    }

    /**
     * @throws SeoProposalRefused
     */
    private function accessToken(): string
    {
        $account = $this->account();
        $key = 'seo:gsc:token:'.md5($account['client_email']);
        $token = Cache::get($key);

        if (is_string($token)) {
            return $token;
        }

        $now = time();
        $assertion = $this->jwt($account, $now);
        $response = $this->send('oauth.token', fn (PendingRequest $http): Response => $http->asForm()->post(self::TOKEN_URL, [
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
    private function send(string $operation, callable $send): Response
    {
        $http = Http::integration('google_search_console', $operation, redact: ['assertion'])
            ->acceptJson()
            ->timeout((int) config('services.search_console.timeout_seconds'))
            ->retry(2, 500, throw: false);

        if (filled(config('services.search_console.proxy'))) {
            $http = $http->withOptions(['proxy' => (string) config('services.search_console.proxy')]);
        }

        try {
            $response = $send($http);
        } catch (ConnectionException) {
            throw new SeoProposalRefused('search_console_unreachable', 'Google could not be reached from the server. If Google refuses its address, set GSC_PROXY.');
        }

        if ($response->failed()) {
            $message = (string) ($response->json('error.message') ?? $response->json('error_description') ?? 'no message');

            throw new SeoProposalRefused('search_console_failed', "Search Console answered {$response->status()}: {$message} The service account must be a user of {$this->property()}.");
        }

        return $response;
    }

    /**
     * The service account from GSC_CREDENTIALS: a path to its JSON key file, or the JSON itself.
     *
     * @return array{client_email: string, private_key: string}
     *
     * @throws SeoProposalRefused
     */
    private function account(): array
    {
        $credentials = trim((string) config('services.search_console.credentials'));

        if ($credentials === '') {
            throw new SeoProposalRefused('phase_not_enabled', 'Search Console is not connected: set GSC_CREDENTIALS to a service account key on the server.');
        }

        $json = str_starts_with($credentials, '{') ? $credentials : (is_readable($credentials) ? (string) file_get_contents($credentials) : '');
        $account = json_decode($json, true);

        if (! is_array($account) || ! is_string($account['client_email'] ?? null) || ! is_string($account['private_key'] ?? null)) {
            throw new SeoProposalRefused('phase_not_enabled', 'GSC_CREDENTIALS is not a readable service account JSON key.');
        }

        return ['client_email' => $account['client_email'], 'private_key' => $account['private_key']];
    }

    /**
     * @param  array{client_email: string, private_key: string}  $account
     *
     * @throws SeoProposalRefused
     */
    private function jwt(array $account, int $now): string
    {
        $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $input = $encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode((string) json_encode([
            'iss' => $account['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $privateKey = openssl_pkey_get_private($account['private_key']);

        if ($privateKey === false || ! openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new SeoProposalRefused('phase_not_enabled', 'The private key in GSC_CREDENTIALS cannot sign.');
        }

        return $input.'.'.$encode($signature);
    }
}
