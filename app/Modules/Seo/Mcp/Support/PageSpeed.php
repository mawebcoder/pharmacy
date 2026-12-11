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
 * Page speed for the SEO MCP server (hutana-page-speed, owner 2026-12-11): real Chrome users' Core Web Vitals from the
 * Chrome UX Report (the latest 28 days and the weekly history) and Lighthouse lab tests from PageSpeed Insights, for
 * hutana.ir's own pages only (a site path is turned into an address on the app's host; no other site is measured).
 * One API key (services.pagespeed.api_key); answers are cached. The key never appears in an answer.
 */
final class PageSpeed
{
    /** The CrUX metrics read, by their API names, with Google's good and poor limits at the 75th percentile. */
    public const array METRICS = [
        'largest_contentful_paint' => ['label' => 'LCP', 'unit' => 'ms', 'good' => 2500, 'poor' => 4000],
        'interaction_to_next_paint' => ['label' => 'INP', 'unit' => 'ms', 'good' => 200, 'poor' => 500],
        'cumulative_layout_shift' => ['label' => 'CLS', 'unit' => '', 'good' => 0.1, 'poor' => 0.25],
        'first_contentful_paint' => ['label' => 'FCP', 'unit' => 'ms', 'good' => 1800, 'poor' => 3000],
        'experimental_time_to_first_byte' => ['label' => 'TTFB', 'unit' => 'ms', 'good' => 800, 'poor' => 1800],
    ];

    public const array FORM_FACTORS = ['PHONE', 'DESKTOP'];

    private const string CRUX_URL = 'https://chromeuxreport.googleapis.com/v1/records:';

    private const string PSI_URL = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

    public static function isConfigured(): bool
    {
        return filled(config('services.pagespeed.api_key'));
    }

    /**
     * The address of a site path on hutana.ir's own host, or the whole site (its origin) for null.
     *
     * @throws SeoProposalRefused
     */
    public static function address(?string $path): string
    {
        $origin = rtrim((string) config('app.url'), '/');

        if ($path === null) {
            return $origin;
        }

        if (! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '://')) {
            throw new SeoProposalRefused('invalid_path', "«{$path}» is not a site path; give a path like /products/x.");
        }

        return $origin.$path;
    }

    /**
     * The latest 28 days of real Chrome users' Core Web Vitals for the site (no path) or one page, or null when CrUX
     * has too few visits for it.
     *
     * @return array{collection_period: array{first: string, last: string}, metrics: array<string, array{label: string, p75: int|float|null, rating: string, good_share: float|null, poor_share: float|null}>}|null
     *
     * @throws SeoProposalRefused
     */
    public function field(?string $path, string $formFactor): ?array
    {
        $answer = $this->crux('queryRecord', $path, $formFactor);

        if ($answer === null) {
            return null;
        }

        $metrics = [];

        foreach (self::METRICS as $name => $limits) {
            $metric = $answer['record']['metrics'][$name] ?? null;

            if (! is_array($metric)) {
                continue;
            }

            $p75 = self::number($metric['percentiles']['p75'] ?? null);
            $histogram = array_values((array) ($metric['histogram'] ?? []));
            $metrics[$name] = [
                'label' => $limits['label'],
                'p75' => $p75,
                'rating' => self::rating($name, $p75),
                'good_share' => isset($histogram[0]['density']) ? round((float) $histogram[0]['density'], 4) : null,
                'poor_share' => isset($histogram[2]['density']) ? round((float) $histogram[2]['density'], 4) : null,
            ];
        }

        return ['collection_period' => self::period($answer['record']['collectionPeriod'] ?? []), 'metrics' => $metrics];
    }

    /**
     * The weekly 75th percentile of each metric over the last months (CrUX History), oldest first, or null when CrUX
     * has too few visits.
     *
     * @return list<array<string, int|float|string|null>>|null one row per week: its last day, then each metric's p75 by label
     *
     * @throws SeoProposalRefused
     */
    public function history(?string $path, string $formFactor): ?array
    {
        $answer = $this->crux('queryHistoryRecord', $path, $formFactor);

        if ($answer === null) {
            return null;
        }

        $periods = array_values((array) ($answer['record']['collectionPeriods'] ?? []));
        $rows = [];

        foreach ($periods as $index => $period) {
            $row = ['week_ending' => self::period($period)['last']];

            foreach (self::METRICS as $name => $limits) {
                $row[$limits['label']] = self::number($answer['record']['metrics'][$name]['percentilesTimeseries']['p75s'][$index] ?? null);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * A Lighthouse lab test of one page (PageSpeed Insights): its performance score, the lab metrics, the biggest
     * opportunities and diagnostics with their estimated savings, and the page's field data when Google has it.
     *
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    public function lab(string $path, string $strategy): array
    {
        $url = self::address($path);
        $query = ['url' => $url, 'strategy' => $strategy, 'category' => 'performance', 'locale' => 'en'];
        $answer = $this->cached('psi', $query, fn (PendingRequest $http): Response => $http->get(self::PSI_URL, [...$query, 'key' => (string) config('services.pagespeed.api_key')]));
        $audits = (array) ($answer['lighthouseResult']['audits'] ?? []);
        $value = fn (string $id): ?float => isset($audits[$id]['numericValue']) ? round((float) $audits[$id]['numericValue'], 3) : null;
        $findings = [];

        foreach ($audits as $id => $audit) {
            $savings = (float) ($audit['details']['overallSavingsMs'] ?? $audit['metricSavings']['LCP'] ?? 0);
            $bytes = (int) ($audit['details']['overallSavingsBytes'] ?? 0);

            if (is_numeric($audit['score'] ?? null) && (float) $audit['score'] < 0.9 && ($savings > 0 || $bytes > 0)) {
                $findings[] = ['audit' => (string) $id, 'title' => (string) ($audit['title'] ?? $id), 'savings_ms' => (int) round($savings), 'savings_bytes' => $bytes, 'display' => (string) ($audit['displayValue'] ?? '')];
            }
        }

        usort($findings, fn (array $a, array $b): int => [$b['savings_ms'], $b['savings_bytes']] <=> [$a['savings_ms'], $a['savings_bytes']]);

        return [
            'url' => $url,
            'strategy' => $strategy,
            'performance_score' => isset($answer['lighthouseResult']['categories']['performance']['score']) ? (int) round((float) $answer['lighthouseResult']['categories']['performance']['score'] * 100) : null,
            'lab' => [
                'LCP_ms' => $value('largest-contentful-paint'),
                'TBT_ms' => $value('total-blocking-time'),
                'CLS' => $value('cumulative-layout-shift'),
                'FCP_ms' => $value('first-contentful-paint'),
                'speed_index_ms' => $value('speed-index'),
            ],
            'opportunities' => array_slice($findings, 0, 15),
            'field_category' => $answer['loadingExperience']['overall_category'] ?? null,
            'note' => 'Lab figures come from one simulated load (Lighthouse); field data (speed_field_data) is what real shoppers get and what Google ranks on.',
        ];
    }

    /**
     * @return array<string, mixed>|null
     *
     * @throws SeoProposalRefused
     */
    private function crux(string $method, ?string $path, string $formFactor): ?array
    {
        $body = [$path === null ? 'origin' : 'url' => self::address($path), 'formFactor' => $formFactor, 'metrics' => array_keys(self::METRICS)];

        return $this->cached('crux.'.$method, $body, fn (PendingRequest $http): Response => $http->post(self::CRUX_URL.$method.'?key='.rawurlencode((string) config('services.pagespeed.api_key')), $body), notFoundIsEmpty: true);
    }

    /**
     * @param  array<string, mixed>  $cacheKey
     * @param  callable(PendingRequest): Response  $send
     * @return ($notFoundIsEmpty is true ? array<string, mixed>|null : array<string, mixed>)
     *
     * @throws SeoProposalRefused
     */
    private function cached(string $operation, array $cacheKey, callable $send, bool $notFoundIsEmpty = false): ?array
    {
        if (! self::isConfigured()) {
            throw new SeoProposalRefused('phase_not_enabled', 'Page speed is not connected: set PAGESPEED_API_KEY on the server (PageSpeed Insights and Chrome UX Report APIs enabled).');
        }

        $key = 'seo:speed:'.$operation.':'.md5((string) json_encode($cacheKey));
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached['answer'];
        }

        $http = Http::integration('pagespeed', $operation, redact: ['key'])
            ->acceptJson()
            ->timeout((int) config('services.pagespeed.timeout_seconds'));

        if (filled(config('services.pagespeed.proxy'))) {
            $http = $http->withOptions(['proxy' => (string) config('services.pagespeed.proxy')]);
        }

        try {
            $response = $send($http);
        } catch (ConnectionException) {
            throw new SeoProposalRefused('pagespeed_unreachable', 'Google could not be reached from the server. If Google refuses its address, set PAGESPEED_PROXY.');
        }

        if ($notFoundIsEmpty && $response->status() === 404) {
            $answer = null;
        } elseif ($response->failed()) {
            throw new SeoProposalRefused('pagespeed_failed', "Google answered {$response->status()}: ".(string) ($response->json('error.message') ?? 'no message').' The API key needs the PageSpeed Insights and Chrome UX Report APIs enabled.');
        } else {
            $answer = (array) $response->json();
        }

        Cache::put($key, ['answer' => $answer], now()->addMinutes(max(1, (int) config('services.pagespeed.cache_minutes'))));

        return $answer;
    }

    private static function rating(string $metric, int|float|null $p75): string
    {
        if ($p75 === null) {
            return 'no_data';
        }

        return match (true) {
            $p75 <= self::METRICS[$metric]['good'] => 'good',
            $p75 <= self::METRICS[$metric]['poor'] => 'needs_improvement',
            default => 'poor',
        };
    }

    private static function number(mixed $value): int|float|null
    {
        return is_numeric($value) ? (str_contains((string) $value, '.') ? round((float) $value, 3) : (int) $value) : null;
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array{first: string, last: string}
     */
    private static function period(array $period): array
    {
        $date = fn (mixed $part): string => is_array($part) ? sprintf('%04d-%02d-%02d', $part['year'] ?? 0, $part['month'] ?? 0, $part['day'] ?? 0) : '';

        return ['first' => $date($period['firstDate'] ?? null), 'last' => $date($period['lastDate'] ?? null)];
    }
}
