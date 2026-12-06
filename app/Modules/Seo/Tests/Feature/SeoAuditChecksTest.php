<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Content\Models\Page;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\BrandEntityChecks;
use App\Modules\Seo\Mcp\Support\HttpCachingCheck;
use App\Modules\Seo\Mcp\Support\RenderedPage;
use App\Modules\Seo\Mcp\Support\SeoPageChecks;
use App\Modules\Seo\Mcp\Support\SeoRecordChecks;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\Toman;
use Illuminate\Support\Facades\Http;

/*
| Read-only checks from the SEO engineering report (2026-12-06): crawl budget, product markup that agrees with the
| page, the store as one entity, and Persian text. They report; they never change the site.
*/

/**
 * @param  list<array<string, mixed>>  $jsonLd
 * @param  list<array{path: string, text: string}>  $links
 */
function renderedPage(array $jsonLd = [], array $links = [], string $bodyText = ''): RenderedPage
{
    return new RenderedPage('/products/x', 200, [], 'کرم آبرسان | هوتانا', 'توضیح', 'http://localhost/products/x', 'index, follow', ['کرم آبرسان'], [], [], [], $jsonLd, $links, [], 100, bodyText: $bodyText);
}

/**
 * @param  list<array<string, mixed>>  $issues
 * @return list<string>
 */
function codes(array $issues): array
{
    return array_values(array_unique(array_column($issues, 'code')));
}

beforeEach(fn () => Http::preventStrayRequests());

it('flags crawlable links to filtered or sorted lists, not pagination', function (): void {
    $issues = SeoPageChecks::check(renderedPage(links: [
        ['path' => '/products?sort=price_asc', 'text' => 'ارزان‌ترین'],
        ['path' => '/products?brand%5B0%5D=2', 'text' => 'نیلوفر'],
        ['path' => '/products?page=2', 'text' => 'صفحه ۲'],
    ]));

    expect(array_column(array_filter($issues, fn (array $issue): bool => $issue['code'] === 'facet_link_crawlable'), 'detail'))
        ->toHaveCount(2)
        ->each->not->toContain('page=2');
});

it('flags an Offer whose price or stock differs from what the page shows', function (): void {
    $product = ['@type' => 'Product', 'name' => 'کرم', 'image' => ['x.jpg'], 'offers' => ['@type' => 'Offer', 'price' => 1_250_000, 'priceCurrency' => 'IRR', 'availability' => 'https://schema.org/InStock']];

    expect(codes(SeoPageChecks::check(renderedPage([$product], bodyText: 'قیمت ۹۹ تومان ناموجود'))))
        ->toContain('offer_price_mismatch', 'offer_availability_mismatch');

    expect(codes(SeoPageChecks::check(renderedPage([$product], bodyText: 'قیمت '.Toman::format(1_250_000).' '.StockStatus::Available->label()))))
        ->not->toContain('offer_price_mismatch', 'offer_availability_mismatch');
});

it('reads the shown offer inside an AggregateOffer and reports variants without ProductGroup markup', function (): void {
    $product = ['@type' => 'Product', 'name' => 'شامپو', 'image' => ['x.jpg'], 'offers' => ['@type' => 'AggregateOffer', 'priceCurrency' => 'IRR', 'lowPrice' => 900_000, 'highPrice' => 1_200_000, 'offerCount' => 2,
        'offers' => [['@type' => 'Offer', 'price' => 900_000, 'priceCurrency' => 'IRR', 'availability' => 'https://schema.org/InStock']]]];

    expect(codes(SeoPageChecks::check(renderedPage([$product], bodyText: Toman::format(900_000).' '.StockStatus::Available->label()))))
        ->toContain('product_group_missing')
        ->not->toContain('product_schema_required', 'offer_price_mismatch');
});

it('flags a rating in the markup while the site shows no product reviews', function (): void {
    $product = ['@type' => 'Product', 'name' => 'کرم', 'image' => ['x.jpg'], 'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => 5, 'reviewCount' => 12]];

    expect(codes(SeoPageChecks::check(renderedPage([$product]))))->toContain('rating_without_reviews');
});

it('finds the real product page\'s Offer in step with the price and stock it shows', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_SLUG => 'urea-cream']);
    ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_PRICE => 2_500_000, ProductVariant::COLUMN_OFFICIAL_PRICE => 2_500_000]);

    $page = app(AppPageRenderer::class)->render('/products/urea-cream');

    expect($page->jsonLdTypes)->toContain('Product')
        ->and(codes(SeoPageChecks::check($page)))->not->toContain('offer_price_mismatch', 'offer_availability_mismatch', 'product_schema_required')
        ->and($page->renderMs)->toBeGreaterThan(0.0);
});

it('counts empty listing pages as a soft-404 risk', function (): void {
    Category::factory()->count(2)->create();

    $soft = collect(SeoRecordChecks::run([SeoEntityType::Category]))->firstWhere('code', 'soft_404_risk');

    expect($soft)->not->toBeNull()
        ->and($soft['count'])->toBe(2)
        ->and($soft['fix'])->toBe('decision');
});

it('reports pages that send no Last-Modified or ETag', function (): void {
    expect(codes(app(HttpCachingCheck::class)->run(['/'])))->toBe(['http_caching_missing']);
});

it('flags Arabic ي and ك in names and products without an English name', function (): void {
    Product::factory()->active()->create([Product::COLUMN_NAME_FA => 'كرم مرطوب‌كننده', Product::COLUMN_NAME_EN => null]);

    expect(codes(SeoRecordChecks::run([SeoEntityType::Product])))->toContain('arabic_characters', 'name_en_missing');
});

it('lists unpublished trust pages and store details that differ across the site', function (): void {
    Page::factory()->create([Page::COLUMN_SLUG => 'about', Page::COLUMN_IS_ACTIVE => true]);
    app(SaveStoreSettings::class)([StoreSettings::PHONE => '021-12345678', StoreSettings::EMAIL => 'info@hutana.ir']);

    $issues = app(BrandEntityChecks::class)->run();
    $trust = collect($issues)->firstWhere('code', 'trust_page_unpublished');

    expect($trust['slugs'])->not->toContain('about')->toContain('terms', 'privacy', 'returns', 'shipping', 'payment-methods', 'licenses')
        ->and(collect($issues)->where('code', 'nap_inconsistent')->pluck('detail')->implode(' '))->not->toContain('The store phone');
});
