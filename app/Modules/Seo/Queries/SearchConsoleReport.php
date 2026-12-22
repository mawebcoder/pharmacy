<?php

declare(strict_types=1);

namespace App\Modules\Seo\Queries;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\KeywordLandingPages;
use App\Modules\Seo\Mcp\Support\SearchConsole;
use App\Modules\Seo\Mcp\Support\SearchConsoleInsights;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use Illuminate\Support\Facades\Cache;

/**
 * Everything the marketing panel («بازاریابی») shows, fetched fresh from Google Search Console for one period and its
 * comparison period: totals, days, queries, pages, query and page pairs, devices, countries, search appearance and
 * search types, submitted sitemaps and URL Inspection of the pages that matter most, plus the striking-distance queries
 * (with Hutana's own landing page) and the pages with a low CTR (with their current title and description). Every
 * figure is kept as Google gave it; the panel interprets them (SearchConsoleFindings).
 */
final readonly class SearchConsoleReport
{
    /** Rows read per dataset at most: Google pages through them MAX_ROWS at a time. */
    public const int ROW_LIMIT = 50000;

    public const array SEARCH_TYPES = ['web', 'image', 'video', 'news', 'discover'];

    private const int STRIKING_LIMIT = 50;

    private const int CTR_ANOMALY_LIMIT = 20;

    /**
     * How long one page's URL Inspection is reused (owner, 2026-12-23): it does not depend on the period, so the five
     * nightly snapshots share one answer per page instead of asking Google five times.
     */
    public const int INSPECTION_CACHE_HOURS = 3;

    public function __construct(
        private SearchConsole $searchConsole,
        private SearchConsoleInsights $insights,
        private KeywordLandingPages $landingPages,
        private AppPageRenderer $renderer,
        private SitemapUrls $sitemap,
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused when Search Console is not connected or answers with an error
     */
    public function build(SearchConsolePeriod $current, SearchConsolePeriod $baseline): array
    {
        $google = $this->searchConsole->fresh();
        $rows = fn (array $dimensions, SearchConsolePeriod $period): array => $google->rows(array_values(array_map(strval(...), $dimensions)), $period, limit: self::ROW_LIMIT);

        $queriesNow = $rows(['query'], $current);
        $pagesNow = $rows(['page'], $current);
        $pages = array_map(fn (array $row): array => [...$row, 'type' => self::pageType($row['path'] ?? null)], $google->merge('page', $rows(['page'], $baseline), $pagesNow));

        return [
            'property' => $google->property(),
            'totals' => ['current' => $this->totals($google, $current), 'baseline' => $this->totals($google, $baseline)],
            'daily' => ['current' => $rows(['date'], $current), 'baseline' => $rows(['date'], $baseline)],
            'queries' => $google->merge('query', $rows(['query'], $baseline), $queriesNow),
            'pages' => $pages,
            'query_pages' => $rows(['query', 'page'], $current),
            'devices' => $google->merge('device', $rows(['device'], $baseline), $rows(['device'], $current)),
            'countries' => $google->merge('country', $rows(['country'], $baseline), $rows(['country'], $current)),
            'appearance' => $rows(['searchAppearance'], $current),
            'search_types' => $this->searchTypes($google, $current),
            'striking' => $this->striking($queriesNow),
            'ctr_anomalies' => $this->ctrAnomalies($pagesNow),
            'sitemaps' => array_map($this->insights->sitemapSummary(...), $google->sitemaps()),
            // Filled afterwards in small batches (InspectSearchConsolePages), so no job runs for minutes.
            'inspections' => [],
            'inspection_paths' => $this->inspectionPaths($pagesNow),
        ];
    }

    /**
     * The kind of page a site path is, for grouping pages: product, category, brand, collection, tag, page, home or
     * other.
     */
    public static function pageType(?string $path): string
    {
        if ($path === null) {
            return 'other';
        }

        if ($path === '/') {
            return 'home';
        }

        $first = explode('/', trim($path, '/'))[0];

        return match ($first) {
            'products', 'p' => 'product',
            'categories' => 'category',
            'brands' => 'brand',
            'collections' => 'collection',
            'tags' => 'tag',
            'pages', 'faq', 'contact', 'pharmacist', 'deals' => 'page',
            default => 'other',
        };
    }

    /**
     * @return array{clicks: int, impressions: int, ctr: float, position: float}
     *
     * @throws SeoProposalRefused
     */
    private function totals(SearchConsole $google, SearchConsolePeriod $period, string $searchType = 'web'): array
    {
        $row = $google->rows([], $period, searchType: $searchType)[0] ?? [];

        return [
            'clicks' => (int) ($row['clicks'] ?? 0),
            'impressions' => (int) ($row['impressions'] ?? 0),
            'ctr' => (float) ($row['ctr'] ?? 0),
            'position' => (float) ($row['position'] ?? 0),
        ];
    }

    /**
     * Totals per search type; a type Google refuses for the property is left out.
     *
     * @return list<array<string, mixed>>
     *
     * @throws SeoProposalRefused
     */
    private function searchTypes(SearchConsole $google, SearchConsolePeriod $period): array
    {
        $types = [];

        foreach (self::SEARCH_TYPES as $type) {
            try {
                $types[] = ['type' => $type, ...$this->totals($google, $period, $type)];
            } catch (SeoProposalRefused $refused) {
                if ($refused->reason !== 'search_console_failed') {
                    throw $refused;
                }
            }
        }

        return $types;
    }

    /**
     * Striking-distance queries with the page built for each phrase.
     *
     * @param  list<array<string, mixed>>  $queries
     * @return list<array<string, mixed>>
     */
    private function striking(array $queries): array
    {
        $striking = array_slice($this->insights->strikingDistance($queries, minImpressions: 10), 0, self::STRIKING_LIMIT);
        $landing = array_column($this->landingPages->map(array_column($striking, 'query'), withCompeting: false), 'best', 'keyword');

        return array_map(function (array $row) use ($landing): array {
            $best = $landing[$row['query']] ?? null;

            return [...$row, 'landing_path' => $best === null ? null : SearchConsole::path((string) $best['url']), 'landing_name' => $best['name'] ?? null];
        }, $striking);
    }

    /**
     * Pages in the top 10 with a CTR below half of what their position predicts, with their current title and
     * description as the app renders them.
     *
     * @param  list<array<string, mixed>>  $pages
     * @return list<array<string, mixed>>
     */
    private function ctrAnomalies(array $pages): array
    {
        $anomalies = array_slice($this->insights->ctrAnomalies($pages, minImpressions: 20), 0, self::CTR_ANOMALY_LIMIT);

        return array_map(function (array $row): array {
            $title = null;
            $description = null;

            if ($row['path'] !== null) {
                try {
                    $page = $this->renderer->render($row['path']);
                    $title = $page->title;
                    $description = $page->description;
                } catch (SeoProposalRefused) {
                    // The page no longer renders: the row still shows Google's figures.
                }
            }

            return [...$row, 'title' => $title, 'meta_description' => $description];
        }, $anomalies);
    }

    /**
     * The pages to inspect: the ones with the most impressions, then the sitemap's pages, up to the configured limit.
     *
     * @param  list<array<string, mixed>>  $pages
     * @return list<string>
     */
    private function inspectionPaths(array $pages): array
    {
        usort($pages, fn (array $a, array $b): int => $b['impressions'] <=> $a['impressions']);
        $paths = array_values(array_filter(array_column($pages, 'path')));

        foreach (SitemapUrls::SECTIONS as $section) {
            foreach ($this->sitemap->section($section) as $address) {
                $paths[] = SearchConsole::path($address['loc']) ?? '/';
            }
        }

        return array_slice(array_values(array_unique($paths)), 0, max(0, (int) config('services.search_console.inspection_limit')));
    }

    /**
     * URL Inspection of some pages, each reused for INSPECTION_CACHE_HOURS. A page Google refuses to inspect keeps its
     * error instead.
     *
     * @param  list<string>  $paths
     * @return list<array<string, mixed>>
     *
     * @throws SeoProposalRefused when Search Console is not connected or unreachable
     */
    public function inspect(array $paths): array
    {
        $google = $this->searchConsole->fresh();
        $results = [];

        foreach ($paths as $path) {
            $url = $google->url($path);

            $results[] = Cache::remember('seo:url-inspection:'.sha1($url), now()->addHours(self::INSPECTION_CACHE_HOURS), function () use ($google, $path, $url): array {
                try {
                    return ['path' => $path, 'url' => $url, 'type' => self::pageType($path), ...$this->insights->inspectionSummary($google->inspect($url))];
                } catch (SeoProposalRefused $refused) {
                    if ($refused->reason !== 'search_console_failed') {
                        throw $refused;
                    }

                    return ['path' => $path, 'url' => $url, 'type' => self::pageType($path), 'error' => $refused->getMessage()];
                }
            });
        }

        return $results;
    }
}
