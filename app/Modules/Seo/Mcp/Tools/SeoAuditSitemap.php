<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Catalog\Queries\SitemapAddresses;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\SeoIssue;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Queries\SitemapUrls;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_audit_sitemap')]
#[Description('Checks the site\'s XML sitemaps (built in the app, not fetched): file sizes against the 50,000-URL limit, lastmod in the future, and, for up to `limit` URLs rendered inside the app, that each answers 200, is indexable and is its own canonical. Also lists sampled sitemap URLs that no rendered page links to (possible orphans).')]
#[IsReadOnly]
final class SeoAuditSitemap extends SeoTool
{
    private const int MAX_URLS_PER_FILE = 50000;

    public function handle(Request $request, SitemapUrls $sitemap, AppPageRenderer $renderer): Response|ResponseFactory
    {
        $input = $request->validate(['limit' => ['sometimes', 'integer', 'min:1', 'max:200']]);
        $files = [];
        $entries = [];

        foreach (SitemapUrls::SECTIONS as $section) {
            $list = $sitemap->section($section);
            $files[$section] = count($list);
            $entries = [...$entries, ...$list];
        }

        for ($file = 1; $file <= $sitemap->productFiles(); $file++) {
            $list = $sitemap->products($file);
            $files['products-'.$file] = count($list);
            $entries = [...$entries, ...$list];
        }

        $issues = [];
        foreach ($files as $name => $count) {
            if ($count > self::MAX_URLS_PER_FILE) {
                $issues[] = SeoIssue::make('sitemap_file_too_large', "{$name} has {$count} URLs.", []);
            }
        }

        foreach ($entries as $entry) {
            if ($entry['lastmod'] !== null && $entry['lastmod']->isFuture()) {
                $issues[] = SeoIssue::make('sitemap_lastmod_future', "{$entry['loc']} has lastmod {$entry['lastmod']->toDateString()}.", ['url' => $entry['loc']]);
            }
        }

        $linked = [];
        $checked = 0;

        try {
            foreach (array_slice($entries, 0, (int) ($input['limit'] ?? 50)) as $entry) {
                $page = $renderer->render($entry['loc']);
                $checked++;
                $at = ['url' => $entry['loc']];
                array_push($linked, ...array_map(fn (array $link): string => (string) parse_url($link['path'], PHP_URL_PATH), $page->links));

                if ($page->status !== 200) {
                    $issues[] = SeoIssue::make('sitemap_non_200', "Answers {$page->status}".($page->redirects === [] ? '' : ' after redirects').'.', $at);
                } elseif ($page->isNoindex()) {
                    $issues[] = SeoIssue::make('sitemap_noindex', 'Listed in the sitemap but noindex.', $at);
                } elseif (rawurldecode((string) $page->canonical) !== rawurldecode($entry['loc'])) {
                    $issues[] = SeoIssue::make('sitemap_not_canonical', "Its canonical is {$page->canonical}.", $at);
                }
            }
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        $linked = array_flip(array_map('rawurldecode', $linked));
        foreach (array_slice($entries, 0, $checked) as $entry) {
            $path = rawurldecode((string) parse_url($entry['loc'], PHP_URL_PATH));

            if (! in_array($path, ['', '/'], true) && ! isset($linked[$path])) {
                $issues[] = SeoIssue::make('orphan_page', "None of the {$checked} rendered pages links here; link it from its category, brand or the home page.", ['url' => $entry['loc']]);
            }
        }

        return $this->answer([
            'files' => $files,
            'products_per_file' => SitemapAddresses::PRODUCTS_PER_FILE,
            'urls' => count($entries),
            'rendered' => $checked,
            'issues' => SeoIssue::sorted($issues),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['limit' => $schema->integer()->description('Sitemap URLs to render, default 50, max 200.')];
    }
}
