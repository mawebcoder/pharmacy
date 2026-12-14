<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

/**
 * The internal link graph of a set of rendered pages (hutana-internal-links, owner 2026-12-14): for every page, how
 * many other pages link to it and with which anchors, how many clicks it is from the home page, and the links that
 * point to broken, redirected or noindex pages. Links on (nearly) every page come from the header, footer or
 * navigation; they are listed apart as template links, so a page's in-content links are what is left. Links with a
 * query string (filters, sorting, pagination, tracking) are not part of the graph.
 */
final class InternalLinkGraph
{
    /** A target linked from at least this share of the rendered pages is a template (layout) link. */
    private const float TEMPLATE_SHARE = 0.8;

    /** Below this many rendered pages no link is treated as a template link. */
    private const int TEMPLATE_MIN_PAGES = 5;

    /** Pages more clicks than this from the home page are hard for Google and shoppers to reach. */
    public const int MAX_DEPTH = 3;

    private const int MAX_ANCHORS = 5;

    private const int MAX_SOURCES = 5;

    /** @var array<string, RenderedPage> path => page */
    private array $pages = [];

    /** @var array<string, array<string, list<string>>> target => source => anchors */
    private array $inlinks = [];

    /** @var array<string, list<string>> source => the targets it links */
    private array $outlinks = [];

    /** @var array<string, true> */
    private array $template = [];

    /**
     * @param  list<RenderedPage>  $pages  the rendered pages, the sources of every link
     * @param  list<string>  $listed  the indexable addresses (sitemap paths)
     */
    public function __construct(array $pages, private readonly array $listed)
    {
        foreach ($pages as $page) {
            $this->pages[self::normalize($page->path)] = $page;
        }

        foreach ($this->pages as $source => $page) {
            $targets = [];

            foreach ($page->links as $link) {
                if (str_contains($link['path'], '?') || str_contains($link['path'], '#')) {
                    continue;
                }

                $target = self::normalize($link['path']);

                if ($target !== $source) {
                    $this->inlinks[$target][$source][] = self::anchor($link['text']);
                    $targets[$target] = true;
                }
            }

            $this->outlinks[$source] = array_map('strval', array_keys($targets));
        }

        $threshold = count($this->pages) < self::TEMPLATE_MIN_PAGES ? PHP_INT_MAX : (int) ceil(count($this->pages) * self::TEMPLATE_SHARE);

        foreach ($this->inlinks as $target => $sources) {
            if (count($sources) >= $threshold) {
                $this->template[$target] = true;
            }
        }
    }

    public static function normalize(string $path): string
    {
        $path = rawurldecode((string) parse_url($path, PHP_URL_PATH));

        return $path === '' || $path === '/' ? '/' : rtrim($path, '/');
    }

    /**
     * @return list<string>
     */
    public function templateLinks(): array
    {
        return array_keys($this->template);
    }

    /**
     * Link targets outside the indexable addresses (and not in the layout), the most linked first: they may be
     * broken, redirected or noindex, so the tool renders them to check.
     *
     * @return list<string>
     */
    public function unlistedTargets(): array
    {
        $listed = array_flip(array_map(self::normalize(...), $this->listed));
        $targets = array_filter(
            array_map('count', $this->inlinks),
            fn (string $target): bool => ! isset($listed[$target]) && ! isset($this->template[$target]),
            ARRAY_FILTER_USE_KEY,
        );
        arsort($targets);

        return array_map('strval', array_keys($targets));
    }

    /**
     * Clicks from the home page to each rendered or linked path, through the rendered pages' links.
     *
     * @return array<string, int>
     */
    public function depths(): array
    {
        if (! isset($this->pages['/'])) {
            return [];
        }

        $depths = ['/' => 0];
        $queue = ['/'];

        while ($queue !== []) {
            $source = array_shift($queue);

            foreach ($this->outlinks[$source] ?? [] as $target) {
                if (! isset($depths[$target])) {
                    $depths[$target] = $depths[$source] + 1;
                    $queue[] = $target;
                }
            }
        }

        return $depths;
    }

    /**
     * Every rendered indexable page with its inlinks, anchors, outlinks and depth, the least linked first.
     *
     * @return list<array{path: string, inlinks: int, template: bool, depth: int|null, outlinks: int, anchors: list<array{text: string, count: int}>, from: list<string>}>
     */
    public function pages(): array
    {
        $depths = $this->depths();
        $listed = array_flip(array_map(self::normalize(...), $this->listed));
        $rows = [];

        foreach (array_keys($this->pages) as $path) {
            if (! isset($listed[$path])) {
                continue;
            }

            $sources = $this->inlinks[$path] ?? [];
            $rows[] = [
                'path' => $path,
                'inlinks' => count($sources),
                'template' => isset($this->template[$path]),
                'depth' => $depths[$path] ?? null,
                'outlinks' => count($this->outlinks[$path] ?? []),
                'anchors' => $this->anchors($sources),
                'from' => array_slice(array_map('strval', array_keys($sources)), 0, self::MAX_SOURCES),
            ];
        }

        usort($rows, fn (array $a, array $b): int => [$a['inlinks'], $a['path']] <=> [$b['inlinks'], $b['path']]);

        return $rows;
    }

    /**
     * Orphans, pages with one inlink, deep pages, and one anchor text used for different pages.
     *
     * @return list<array<string, mixed>>
     */
    public function issues(): array
    {
        $issues = [];
        $rendered = count($this->pages);

        foreach ($this->pages() as $row) {
            $at = ['url' => $row['path'], 'path' => $row['path']];

            if ($row['path'] === '/') {
                continue;
            }

            if ($row['inlinks'] === 0) {
                $issues[] = SeoIssue::make('orphan_page', "None of the {$rendered} rendered pages links here; link it from its category, brand or a related page.", $at);
            } elseif ($row['inlinks'] === 1 && ! $row['template']) {
                $issues[] = SeoIssue::make('weak_inlinks', "Only {$row['from'][0]} links here; add links from related hubs and products.", $at);
            }

            if ($row['depth'] !== null && $row['depth'] > self::MAX_DEPTH) {
                $issues[] = SeoIssue::make('deep_page', "{$row['depth']} clicks from the home page; link it from a category or brand hub.", $at);
            }
        }

        foreach ($this->sharedAnchors() as $anchor => $targets) {
            $issues[] = SeoIssue::make('anchor_shared', "The anchor «{$anchor}» points to ".count($targets).' different pages: '.implode(', ', array_slice($targets, 0, self::MAX_SOURCES)).'. Give each page its own anchor so Google knows which page owns the phrase.', ['anchor' => $anchor, 'targets' => $targets]);
        }

        return $issues;
    }

    /**
     * Issues for the unlisted targets the tool rendered: broken, redirected or noindex.
     *
     * @param  array<string, RenderedPage>  $targets  path => its rendered page
     * @return list<array<string, mixed>>
     */
    public function targetIssues(array $targets): array
    {
        $issues = [];

        foreach ($targets as $path => $page) {
            $from = array_slice(array_map('strval', array_keys($this->inlinks[$path] ?? [])), 0, self::MAX_SOURCES);
            $at = ['url' => $path, 'from' => $from, 'links' => count($this->inlinks[$path] ?? [])];

            if ($page->status !== 200) {
                $issues[] = SeoIssue::make('link_broken', "Linked from {$at['links']} pages but answers {$page->status}.", $at);
            } elseif ($page->redirects !== []) {
                $issues[] = SeoIssue::make('link_to_redirect', "Linked from {$at['links']} pages but redirects to {$page->path}; link the final address.", $at);
            } elseif ($page->isNoindex()) {
                $issues[] = SeoIssue::make('link_to_noindex', "Linked from {$at['links']} pages but noindex.", $at);
            }
        }

        return $issues;
    }

    /**
     * Anchor texts (outside the layout) that point to two or more different pages.
     *
     * @return array<string, list<string>>
     */
    private function sharedAnchors(): array
    {
        $byAnchor = [];

        foreach ($this->inlinks as $target => $sources) {
            if (isset($this->template[$target])) {
                continue;
            }

            foreach ($sources as $anchors) {
                foreach ($anchors as $anchor) {
                    if (mb_strlen($anchor) >= 3) {
                        $byAnchor[$anchor][$target] = true;
                    }
                }
            }
        }

        return array_map(
            fn (array $targets): array => array_map('strval', array_keys($targets)),
            array_filter($byAnchor, fn (array $targets): bool => count($targets) > 1),
        );
    }

    /**
     * @param  array<string, list<string>>  $sources
     * @return list<array{text: string, count: int}>
     */
    private function anchors(array $sources): array
    {
        $counts = array_count_values(array_filter(array_merge(...array_values($sources)), fn (string $text): bool => $text !== ''));
        arsort($counts);

        return array_map(
            fn (string|int $text, int $count): array => ['text' => (string) $text, 'count' => $count],
            array_keys(array_slice($counts, 0, self::MAX_ANCHORS, true)),
            array_slice($counts, 0, self::MAX_ANCHORS, true),
        );
    }

    private static function anchor(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
