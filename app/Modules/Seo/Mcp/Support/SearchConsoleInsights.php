<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

/**
 * The Search Console analyses shared by the SEO MCP tools and the marketing panel («بازاریابی»), on rows as
 * SearchConsole::rows() and compare() return them: striking-distance queries, CTR below what the position predicts,
 * decaying queries or pages, and queries several pages split. Pure functions of the rows; nothing is fetched here.
 */
final class SearchConsoleInsights
{
    /** A general CTR curve for positions 1–10, used where the site has too few pairs at a position. */
    public const array BENCHMARK_CTR = [1 => 0.28, 2 => 0.16, 3 => 0.11, 4 => 0.08, 5 => 0.06, 6 => 0.045, 7 => 0.035, 8 => 0.03, 9 => 0.025, 10 => 0.02];

    /** Pairs at one rounded position before the site's own median CTR replaces the benchmark. */
    public const int MIN_SITE_SAMPLES = 5;

    /**
     * Queries at average positions min–max with at least minImpressions, most impressions first.
     *
     * @param  list<array<string, mixed>>  $queries  rows grouped by query
     * @return list<array<string, mixed>>
     */
    public function strikingDistance(array $queries, float $minPosition = 4, float $maxPosition = 20, int $minImpressions = 50): array
    {
        $striking = array_values(array_filter(
            $queries,
            fn (array $row): bool => $row['position'] >= $minPosition && $row['position'] <= $maxPosition && $row['impressions'] >= $minImpressions,
        ));
        usort($striking, fn (array $a, array $b): int => $b['impressions'] <=> $a['impressions']);

        return $striking;
    }

    /**
     * Rows in the top 10 with at least minImpressions whose CTR is below maxRatio of what their position predicts, most
     * missed clicks first. Each gets expected_ctr, expected_from (site or benchmark) and missed_clicks.
     *
     * @param  list<array<string, mixed>>  $rows  rows grouped by query and page (or by page alone)
     * @return list<array<string, mixed>>
     */
    public function ctrAnomalies(array $rows, int $minImpressions = 100, float $maxRatio = 0.5): array
    {
        $candidates = array_values(array_filter($rows, fn (array $row): bool => $row['position'] <= 10 && $row['impressions'] >= $minImpressions));
        $siteCurve = $this->siteCurve($candidates);
        $anomalies = [];

        foreach ($candidates as $row) {
            $slot = max(1, min(10, (int) round($row['position'])));
            $expected = $siteCurve[$slot] ?? self::BENCHMARK_CTR[$slot];

            if ($row['ctr'] < $expected * $maxRatio) {
                $anomalies[] = [
                    ...$row,
                    'expected_ctr' => round($expected, 4),
                    'expected_from' => isset($siteCurve[$slot]) ? 'site' : 'benchmark',
                    'missed_clicks' => (int) round($row['impressions'] * $expected - $row['clicks']),
                ];
            }
        }

        usort($anomalies, fn (array $a, array $b): int => $b['missed_clicks'] <=> $a['missed_clicks']);

        return $anomalies;
    }

    /**
     * Compared rows whose metric fell by at least minDropPercent from at least minBaseline, biggest loss first.
     *
     * @param  list<array<string, mixed>>  $compared  rows as SearchConsole::compare() returns them
     * @return list<array<string, mixed>>
     */
    public function decayed(array $compared, string $metric = 'clicks', int $minDropPercent = 30, int $minBaseline = 10): array
    {
        $decayed = array_values(array_filter(
            $compared,
            fn (array $row): bool => $row[$metric.'_before'] >= $minBaseline && $row[$metric.'_change'] < 0 && -$row[$metric.'_change'] * 100 >= $minDropPercent * $row[$metric.'_before'],
        ));
        usort($decayed, fn (array $a, array $b): int => $a[$metric.'_change'] <=> $b[$metric.'_change']);

        return $decayed;
    }

    /**
     * Queries for which 2 or more pages each got at least minPageImpressions, most impressions first; main_page is the
     * one with the most clicks.
     *
     * @param  list<array<string, mixed>>  $pairs  rows grouped by query and page
     * @return list<array{query: string, impressions: int, clicks: int, main_page: string, pages: list<array<string, mixed>>}>
     */
    public function cannibalized(array $pairs, int $minPageImpressions = 10): array
    {
        $byQuery = [];

        foreach ($pairs as $row) {
            if ($row['impressions'] >= $minPageImpressions) {
                $byQuery[$row['query']][] = $row;
            }
        }

        $cannibalized = [];

        foreach ($byQuery as $query => $pages) {
            if (count($pages) < 2) {
                continue;
            }

            $impressions = array_sum(array_column($pages, 'impressions'));
            usort($pages, fn (array $a, array $b): int => [$b['clicks'], $b['impressions']] <=> [$a['clicks'], $a['impressions']]);

            $cannibalized[] = [
                'query' => (string) $query,
                'impressions' => $impressions,
                'clicks' => array_sum(array_column($pages, 'clicks')),
                'main_page' => $pages[0]['page'],
                'pages' => array_map(fn (array $page): array => [
                    'page' => $page['page'],
                    'path' => $page['path'],
                    'clicks' => $page['clicks'],
                    'impressions' => $page['impressions'],
                    'impression_share' => round($page['impressions'] / max(1, $impressions), 2),
                    'position' => $page['position'],
                ], $pages),
            ];
        }

        usort($cannibalized, fn (array $a, array $b): int => $b['impressions'] <=> $a['impressions']);

        return $cannibalized;
    }

    /**
     * The fields of a URL Inspection answer worth reading, flat.
     *
     * @param  array<string, mixed>  $result  SearchConsole::inspect()
     * @return array<string, mixed>
     */
    public function inspectionSummary(array $result): array
    {
        $index = (array) ($result['indexStatusResult'] ?? []);
        $googleCanonical = $index['googleCanonical'] ?? null;
        $userCanonical = $index['userCanonical'] ?? null;

        return [
            'verdict' => $index['verdict'] ?? null,
            'coverage_state' => $index['coverageState'] ?? null,
            'indexing_state' => $index['indexingState'] ?? null,
            'robots_txt_state' => $index['robotsTxtState'] ?? null,
            'page_fetch_state' => $index['pageFetchState'] ?? null,
            'google_canonical' => $googleCanonical,
            'user_canonical' => $userCanonical,
            'canonical_mismatch' => $googleCanonical !== null && $userCanonical !== null && rawurldecode((string) $googleCanonical) !== rawurldecode((string) $userCanonical),
            'last_crawl_time' => $index['lastCrawlTime'] ?? null,
            'crawled_as' => $index['crawledAs'] ?? null,
            'sitemaps' => array_values((array) ($index['sitemap'] ?? [])),
            'referring_urls' => array_slice(array_values((array) ($index['referringUrls'] ?? [])), 0, 10),
            'rich_results_verdict' => $result['richResultsResult']['verdict'] ?? null,
        ];
    }

    /**
     * One submitted sitemap, flat.
     *
     * @param  array<string, mixed>  $sitemap  one of SearchConsole::sitemaps()
     * @return array{path: string|null, last_submitted: string|null, last_downloaded: string|null, is_pending: bool, is_sitemaps_index: bool, errors: int, warnings: int, contents: list<array{type: string|null, submitted: int}>}
     */
    public function sitemapSummary(array $sitemap): array
    {
        return [
            'path' => $sitemap['path'] ?? null,
            'last_submitted' => $sitemap['lastSubmitted'] ?? null,
            'last_downloaded' => $sitemap['lastDownloaded'] ?? null,
            'is_pending' => (bool) ($sitemap['isPending'] ?? false),
            'is_sitemaps_index' => (bool) ($sitemap['isSitemapsIndex'] ?? false),
            'errors' => (int) ($sitemap['errors'] ?? 0),
            'warnings' => (int) ($sitemap['warnings'] ?? 0),
            'contents' => array_map(fn (array $content): array => [
                'type' => $content['type'] ?? null,
                'submitted' => (int) ($content['submitted'] ?? 0),
            ], array_values((array) ($sitemap['contents'] ?? []))),
        ];
    }

    /**
     * The site's median CTR at each rounded position with enough pairs.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<int, float>
     */
    private function siteCurve(array $rows): array
    {
        $bySlot = [];

        foreach ($rows as $row) {
            $bySlot[max(1, min(10, (int) round($row['position'])))][] = $row['ctr'];
        }

        $curve = [];

        foreach ($bySlot as $slot => $ctrs) {
            if (count($ctrs) >= self::MIN_SITE_SAMPLES) {
                sort($ctrs);
                $middle = intdiv(count($ctrs), 2);
                $curve[$slot] = count($ctrs) % 2 === 1 ? $ctrs[$middle] : ($ctrs[$middle - 1] + $ctrs[$middle]) / 2;
            }
        }

        return $curve;
    }
}
