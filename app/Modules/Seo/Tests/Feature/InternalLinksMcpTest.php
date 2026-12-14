<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Support\InternalLinkGraph;
use App\Modules\Seo\Mcp\Support\RenderedPage;
use App\Modules\Seo\Mcp\Tools\SeoAuditInternalLinks;
use Illuminate\Support\Facades\Http;

/*
| The internal link graph for hutana-internal-links (owner, 2026-12-14): which pages link where and with which anchors,
| click depth from the home page, and links to broken, redirected or noindex pages. Read-only.
*/

/**
 * @param  list<string>  $links  linked paths, each with the anchor «text of <path>» unless given as path|anchor
 */
function linkingPage(string $path, array $links, int $status = 200, array $redirects = [], ?string $robots = 'index, follow'): RenderedPage
{
    return new RenderedPage($path, $status, $redirects, 'صفحه', null, null, $robots, [], [], [], [], [], array_map(function (string $link): array {
        [$target, $anchor] = str_contains($link, '|') ? explode('|', $link, 2) : [$link, 'text of '.$link];

        return ['path' => $target, 'text' => $anchor];
    }, $links), [], 100);
}

beforeEach(fn () => Http::preventStrayRequests());

it('counts inlinks and anchors per page, sets nav links apart and finds orphan, weak and deep pages', function (): void {
    $nav = ['/', '/categories/skin'];
    $graph = new InternalLinkGraph([
        linkingPage('/', [...$nav, '/brands/a']),
        linkingPage('/categories/skin', [...$nav, '/categories/skin/serum', '/brands/a|سرم']),
        linkingPage('/categories/skin/serum', [...$nav, '/products/one|سرم', '/products/one?color=red']),
        linkingPage('/products/one', [...$nav, '/products/two']),
        linkingPage('/products/two', [...$nav, '/products/three']),
        linkingPage('/products/three', $nav),
        linkingPage('/brands/a', $nav),
        linkingPage('/pages/lonely', $nav),
    ], ['/', '/categories/skin', '/categories/skin/serum', '/products/one', '/products/two', '/products/three', '/brands/a', '/pages/lonely']);

    $pages = collect($graph->pages())->keyBy('path');
    $issues = collect($graph->issues());

    expect($graph->templateLinks())->toEqualCanonicalizing(['/', '/categories/skin'])
        ->and($pages['/brands/a'])->toMatchArray(['inlinks' => 2, 'depth' => 1, 'anchors' => [['text' => 'text of /brands/a', 'count' => 1], ['text' => 'سرم', 'count' => 1]]])
        ->and($pages['/products/one'])->toMatchArray(['inlinks' => 1, 'depth' => 3, 'from' => ['/categories/skin/serum']])
        ->and($pages['/products/three']['depth'])->toBe(5)
        ->and($pages['/pages/lonely']['depth'])->toBeNull()
        ->and($issues->where('code', 'orphan_page')->pluck('url')->all())->toBe(['/pages/lonely'])
        ->and($issues->where('code', 'weak_inlinks')->pluck('url')->all())->toEqualCanonicalizing(['/categories/skin/serum', '/products/one', '/products/two', '/products/three'])
        ->and($issues->where('code', 'deep_page')->pluck('url')->all())->toEqualCanonicalizing(['/products/two', '/products/three'])
        ->and($issues->firstWhere('code', 'anchor_shared'))->toMatchArray(['anchor' => 'سرم', 'targets' => ['/brands/a', '/products/one']]);
});

it('lists links outside the sitemap, most linked first, and reports the broken, redirected and noindex ones', function (): void {
    $graph = new InternalLinkGraph([
        linkingPage('/', ['/old', '/gone', '/cart']),
        linkingPage('/categories/skin', ['/old', '/products/one']),
    ], ['/', '/categories/skin', '/products/one']);

    expect($graph->unlistedTargets())->toBe(['/old', '/gone', '/cart']);

    $issues = collect($graph->targetIssues([
        '/old' => linkingPage('/categories/skin', [], redirects: ['/old']),
        '/gone' => linkingPage('/gone', [], status: 404),
        '/cart' => linkingPage('/cart', [], robots: 'noindex, follow'),
    ]))->keyBy('code');

    expect($issues['link_to_redirect'])->toMatchArray(['url' => '/old', 'links' => 2, 'from' => ['/', '/categories/skin']])
        ->and($issues['link_broken']['url'])->toBe('/gone')
        ->and($issues['link_to_noindex']['url'])->toBe('/cart');
});

it('maps the internal links of pages rendered inside the app and refuses other hosts', function (): void {
    Category::factory()->create([Category::COLUMN_SLUG => 'hair-care']);

    HutanaSeoServer::tool(SeoAuditInternalLinks::class, ['limit' => 5, 'paths' => ['/categories/hair-care'], 'check_targets' => 2])
        ->assertOk()
        ->assertSee(['"rendered":', '"template_links":', '/categories/hair-care']);

    HutanaSeoServer::tool(SeoAuditInternalLinks::class, ['paths' => ['https://evil.example/x']])->assertHasErrors(['invalid_path']);
});
