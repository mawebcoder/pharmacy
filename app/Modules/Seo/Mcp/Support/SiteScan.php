<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Http\Controllers\RobotsController;
use App\Modules\Seo\Queries\SitemapUrls;

/**
 * The public half of the whole-site scan (hutana-seo-mcp): every sitemap address, the listing pages with their
 * filter, sort, tracking and pagination variants, robots.txt and the sitemap itself, rendered inside the app and
 * checked page by page, then across pages (shared titles and descriptions). Issues repeated on many pages by the
 * layout are merged into one, with the pages listed.
 */
final readonly class SiteScan
{
    private const array VARIANT_PATHS = ['/products', '/categories', '/collections', '/deals'];

    private const array VARIANTS = ['?sort=price_asc', '?min=1000', '?utm_source=scan', '?page=2'];

    private const int MAX_PATHS_PER_ISSUE = 10;

    private const string LAYOUT = 'resources/views/layouts/app.blade.php (or a component it includes)';

    public function __construct(
        private AppPageRenderer $renderer,
        private SitemapUrls $sitemap,
        private HttpCachingCheck $caching,
        private BrandEntityChecks $brand,
    ) {}

    /**
     * @return array{issues: list<array<string, mixed>>, pages: int, total_pages: int, next_offset: int|null}
     */
    public function run(int $offset, int $limit): array
    {
        $paths = $this->paths();
        $batch = array_slice($paths, $offset, $limit);
        $issues = [];
        $titles = [];
        $descriptions = [];

        foreach ($batch as $path) {
            try {
                $page = $this->renderer->render($path);
            } catch (SeoProposalRefused) {
                continue;
            }

            // A list of one page has no ?page=2: it is rightly not found (owner, 2026-12-13).
            if ($page->status === 404 && str_contains($path, 'page=')) {
                continue;
            }

            $issues = [...$issues, ...SeoPageChecks::check($page)];

            // Tracking links and further pages of a list point their canonical elsewhere or may share the first page's title.
            if ($page->status === 200 && ! $page->isNoindex() && ! str_contains($path, 'utm_') && ! str_contains($path, 'page=')) {
                $titles[(string) $page->title][] = $page->path;
                $descriptions[(string) $page->description][] = $page->path;

                if (blank($page->description)) {
                    $issues[] = SeoIssue::make('description_missing_on_page', 'No meta description.', ['path' => $page->path]);
                }
            }

            if (in_array(parse_url($path, PHP_URL_PATH), self::VARIANT_PATHS, true) && str_contains($path, '?') && ! str_contains($path, 'utm_') && ! str_contains($path, 'page=') && $page->status === 200 && ! $page->isNoindex()) {
                $issues[] = SeoIssue::make('facet_not_noindex', "{$path} is indexable; filters and sorting must be noindex.", ['path' => $path]);
            }
        }

        foreach ([[$titles, 'duplicate_page_title', 'Same <title> «%s»'], [$descriptions, 'duplicate_page_description', 'Same meta description «%s»']] as [$groups, $code, $detail]) {
            foreach ($groups as $value => $pagePaths) {
                if (count($pagePaths) > 1 && $value !== '') {
                    $issue = SeoIssue::make($code, sprintf($detail, mb_substr((string) $value, 0, 80)), ['paths' => $pagePaths]);
                    // The home page keeps the site-wide description; others repeating it are what need their own.
                    $fixed = array_values(array_filter($pagePaths, fn (string $pagePath): bool => $pagePath !== '/' && ! self::isRecordPage($pagePath)));

                    // Pages without a record behind them (home, lists, contact…) get their text from code.
                    $issues[] = $fixed === [] ? $issue : [...$issue, 'fix' => SeoIssue::FIX_CODE, 'detail' => $issue['detail'].'; the fixed pages '.implode(', ', $fixed).' set it in code'];
                }
            }
        }

        if ($offset === 0) {
            $issues = [...$issues, ...$this->robots(), ...$this->caching->run(), ...$this->brand->run()];
        }

        $end = $offset + count($batch);

        return [
            'issues' => self::merge($issues),
            'pages' => count($batch),
            'total_pages' => count($paths),
            'next_offset' => $end < count($paths) ? $end : null,
        ];
    }

    /**
     * Pages whose title and description come from a record the agent can propose for.
     */
    private static function isRecordPage(string $path): bool
    {
        return preg_match('#^/(products|categories|brands|t|collections|pages)/[^/?]+#', $path) === 1;
    }

    /**
     * Every public address to check: the sitemap, then the listing variants.
     *
     * @return list<string>
     */
    private function paths(): array
    {
        $paths = [];

        foreach (SitemapUrls::SECTIONS as $section) {
            foreach ($this->sitemap->section($section) as $entry) {
                $paths[] = AppPageRenderer::path($entry['loc']);
            }
        }

        for ($file = 1; $file <= $this->sitemap->productFiles(); $file++) {
            foreach ($this->sitemap->products($file) as $entry) {
                $paths[] = AppPageRenderer::path($entry['loc']);
            }
        }

        foreach (self::VARIANT_PATHS as $listing) {
            foreach (self::VARIANTS as $variant) {
                $paths[] = $listing.$variant;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * robots.txt rules (production ones, whatever the environment) and the pages that need them.
     *
     * @return list<array<string, mixed>>
     */
    private function robots(): array
    {
        $issues = [];

        foreach (['/build/', '/css/', '/js/', '/storage/', '/media/'] as $asset) {
            foreach (RobotsController::CLOSED as $rule) {
                if (str_starts_with($asset, $rule)) {
                    $issues[] = SeoIssue::make('robots_blocks_assets', "robots.txt rule {$rule} blocks {$asset}.", []);
                }
            }
        }

        foreach (['/track', '/cart', '/login', '/checkout'] as $path) {
            try {
                $page = $this->renderer->render($path);
            } catch (SeoProposalRefused) {
                continue;
            }

            if ($page->status === 200 && $page->isNoindex()) {
                $issues[] = SeoIssue::make('noindex_blocked_by_robots', "{$path} is noindex and also disallowed in robots.txt, so Google cannot read its noindex; links from other sites can still get it indexed without content. Keep one of the two (owner's decision).", ['path' => $path]);
            }
        }

        return $issues;
    }

    /**
     * One issue per problem: the same finding on many pages (a layout image, a footer link) is listed once with its
     * pages.
     *
     * @param  list<array<string, mixed>>  $issues
     * @return list<array<string, mixed>>
     */
    private static function merge(array $issues): array
    {
        $merged = [];

        foreach ($issues as $issue) {
            $path = $issue['path'] ?? null;
            $key = $issue['code'].'|'.$issue['detail'];

            if ($path === null || ! isset($merged[$key])) {
                $merged[$key] = array_diff_key($issue, ['path' => true]) + ($path === null ? [] : ['paths' => [$path], 'pages' => 1]);

                continue;
            }

            $merged[$key]['pages']++;

            if (count($merged[$key]['paths']) < self::MAX_PATHS_PER_ISSUE) {
                $merged[$key]['paths'][] = $path;
            }

            // The same finding on pages rendered by different views comes from the shared layout or its components.
            if (($merged[$key]['file'] ?? null) !== ($issue['file'] ?? null) && isset($issue['file'])) {
                $merged[$key]['file'] = self::LAYOUT;
            }
        }

        return array_values($merged);
    }
}
