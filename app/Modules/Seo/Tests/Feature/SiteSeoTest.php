<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Content\Database\Seeders\MenusSeeder;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\SeoRunAutomatedSeoScan;
use App\Modules\Seo\Models\SeoRedirect;
use App\Modules\Seo\Support\SeoDefaults;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => Http::preventStrayRequests());

it('gives each product list page its own meta description instead of the site default', function (): void {
    $descriptions = collect(['/products', '/categories', '/collections', '/deals'])
        ->map(function (string $path): string {
            preg_match('/<meta name="description" content="([^"]*)"/', (string) $this->get($path)->assertOk()->getContent(), $match);

            return $match[1] ?? '';
        });

    expect($descriptions->unique())->toHaveCount(4)
        ->and($descriptions)->not->toContain(SeoDefaults::DESCRIPTION);
});

it('writes each footer column title once, so the heading reads as it is', function (): void {
    $this->seed(MenusSeeder::class);
    $html = (string) $this->get('/')->assertOk()->getContent();
    preg_match_all('#<footer.*?</footer>#s', $html, $footer);
    preg_match_all('#<h2[^>]*>(.*?)</h2>#s', $footer[0][0] ?? '', $headings);

    foreach ($headings[1] as $heading) {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($heading)));
        $half = mb_substr($text, 0, intdiv(mb_strlen($text), 2));

        expect($text)->not->toBe(trim($half).' '.trim($half));
    }

    expect($headings[1])->not->toBeEmpty();
});

it('scans the whole site in one call and says who fixes each finding', function (): void {
    Category::factory()->count(2)->create([Category::COLUMN_NAME_FA => 'مراقبت پوست']);
    SeoRedirect::factory()->create([SeoRedirect::COLUMN_FROM_PATH => '/a', SeoRedirect::COLUMN_TO_PATH => '/b']);
    SeoRedirect::factory()->create([SeoRedirect::COLUMN_FROM_PATH => '/b', SeoRedirect::COLUMN_TO_PATH => '/a']);

    HutanaSeoServer::tool(SeoRunAutomatedSeoScan::class, [])
        ->assertOk()
        ->assertSee(['"by_fix"', '"pages_checked"', 'not_covered', 'redirect_loop', 'duplicate_title', '"fix":"proposal"', '"fix":"admin"', '"fix":"decision"']);
});
