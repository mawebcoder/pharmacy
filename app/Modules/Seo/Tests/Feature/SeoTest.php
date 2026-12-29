<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Livewire\ProductListing as ProductListingComponent;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Queries\CategoryTree;
use App\Modules\Media\Actions\AttachImage;
use App\Modules\Media\Models\Media;
use App\Modules\Seo\Actions\SaveRedirect;
use App\Modules\Seo\Data\SeoRedirectData;
use App\Modules\Seo\Enums\RedirectSource;
use App\Modules\Seo\Exceptions\RedirectRefused;
use App\Modules\Seo\Models\SeoRedirect;
use App\Modules\Seo\Support\SeoText;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

use function Pest\Livewire\livewire;

/**
 * @return list<array<string, mixed>>
 */
function jsonLd(TestResponse $response): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', (string) $response->getContent(), $matches);

    return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
}

function sellableProduct(string $slug, array $variant = []): Product
{
    $product = Product::factory()->active()->create([Product::COLUMN_SLUG => $slug, Product::COLUMN_NAME_FA => 'کرم اوره']);
    ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_PRICE => 2_500_000, ProductVariant::COLUMN_OFFICIAL_PRICE => 2_500_000, ...$variant]);

    return $product->fresh();
}

describe('head tags', function (): void {
    it('gives a product page Product and BreadcrumbList JSON-LD with its price in rial and its stock', function (): void {
        $product = sellableProduct('urea-cream', [ProductVariant::COLUMN_STOCK_STATUS => StockStatus::OutOfStock, ProductVariant::COLUMN_SKU => 'UREA-50']);

        $response = $this->get('/products/urea-cream')->assertOk();
        $blocks = collect(jsonLd($response))->keyBy('@type');

        expect($blocks['Product']['name'])->toBe('کرم اوره')
            ->and($blocks['Product']['sku'])->toBe('UREA-50')
            ->and($blocks['Product']['offers'])->toMatchArray(['priceCurrency' => 'IRR', 'price' => 2_500_000, 'availability' => 'https://schema.org/OutOfStock'])
            ->and(collect($blocks['BreadcrumbList']['itemListElement'])->last()['name'])->toBe('کرم اوره');
        $response->assertSee('<title>کرم اوره | هوتانا</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', $product->getSlug()).'">', false)
            ->assertSee('<meta property="og:type" content="product">', false);
    });

    it('tells Google the return policy and delivery time on every product offer and on the store', function (): void {
        sellableProduct('urea-cream');

        $offer = collect(jsonLd($this->get('/products/urea-cream')->assertOk()))->firstWhere('@type', 'Product')['offers'];
        $store = collect(jsonLd($this->get('/')->assertOk()))->firstWhere('@type', 'OnlineStore');
        $policy = [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'IR',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => 1,
            'returnMethod' => 'https://schema.org/ReturnByMail',
            'returnFees' => 'https://schema.org/FreeReturn',
        ];

        expect($offer['hasMerchantReturnPolicy'])->toBe($policy)
            ->and($store['hasMerchantReturnPolicy'])->toBe($policy)
            ->and($offer['shippingDetails']['shippingDestination']['addressCountry'])->toBe('IR')
            ->and($offer['shippingDetails']['deliveryTime']['handlingTime'])->toMatchArray(['minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY'])
            ->and($offer['shippingDetails']['deliveryTime']['transitTime'])->toMatchArray(['minValue' => 1, 'maxValue' => 3, 'unitCode' => 'DAY'])
            ->and($offer['shippingDetails'])->not->toHaveKey('shippingRate');
    });

    it('leaves the offer out for prescription drugs, which are not sold online', function (): void {
        $rx = Product::factory()->active()->rx()->withVariants()->create([Product::COLUMN_SLUG => 'rx-drug']);

        $product = collect(jsonLd($this->get('/products/rx-drug')->assertOk()))->firstWhere('@type', 'Product');

        expect($product)->not->toHaveKey('offers')->and($rx->exists)->toBeTrue();
    });

    it('keeps a shopper\'s own pages and filtered lists out of search results, with the clean address as canonical', function (): void {
        $this->get('/cart')->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/search?q=کرم')->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get('/products?brand[]=1&sort=cheapest')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('products.index').'">', false);

        foreach (range(1, 21) as $number) {
            sellableProduct('listed-'.$number);
        }

        $this->get('/products?page=2')
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
            ->assertSee('<link rel="canonical" href="'.route('products.index').'?page=2">', false);

        $this->get('/products?utm_source=instagram&utm_campaign=yalda&fbclid=abc')
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false)
            ->assertSee('<link rel="canonical" href="'.route('products.index').'">', false);
    });

    it('describes the store on the home page', function (): void {
        $types = collect(jsonLd($this->get('/')->assertOk()))->pluck('@type')->all();

        expect($types)->toBe(['OnlineStore', 'WebSite']);
    });

    it('says what the store sells in the home page title, and shares the branded 1200×630 card as a large preview', function (): void {
        $this->get('/')->assertOk()
            ->assertSee('<title>خرید آنلاین محصولات آرایشی، بهداشتی و مکمل | هوتانا</title>', false)
            ->assertSee('<meta property="og:image" content="'.url('/brand/hutana-share.png?v='), false)
            ->assertSee('<meta property="og:image:type" content="image/png">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta name="twitter:image" content="'.url('/brand/hutana-share.png?v='), false)
            ->assertDontSee('product:price:amount', false);
    });

    it('shares a product as its photo on a 1200×630 JPEG card, with its price in rial and its stock', function (): void {
        Storage::fake(originalsDisk());
        Storage::fake(variantsDisk());
        $product = sellableProduct('urea-cream', [ProductVariant::COLUMN_STOCK_STATUS => StockStatus::Available]);
        /** @var Media $photo */
        $photo = app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200))->fresh();

        [$width, $height] = getimagesizefromstring(Storage::disk(variantsDisk())->get($photo->getPathRelativeToRoot('product-share-jpg')));

        expect([$width, $height])->toBe([1200, 630]);
        $this->get('/products/urea-cream')->assertOk()
            ->assertSee('<meta property="og:image" content="'.url($photo->shareUrl()).'">', false)
            ->assertSee('<meta property="og:image:type" content="image/jpeg">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta property="og:image:alt" content="کرم اوره">', false)
            ->assertSee('<meta property="product:price:amount" content="2500000">', false)
            ->assertSee('<meta property="product:price:currency" content="IRR">', false)
            ->assertSee('<meta property="product:availability" content="in stock">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    });

    it('shares a product photo made before share cards existed as its 1200px JPEG until it is regenerated', function (): void {
        Storage::fake(originalsDisk());
        Storage::fake(variantsDisk());
        $product = sellableProduct('urea-cream');
        $photo = app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200))->fresh();
        $photo->markAsConversionNotGenerated('product-share-jpg')->save();

        $this->get('/products/urea-cream')->assertOk()
            ->assertSee('<meta property="og:image" content="'.url($photo->url(1200, 'jpg')).'">', false)
            ->assertSee('<meta property="og:image:height" content="1200">', false);
    });

    it('shares a category without products as the branded card, even one with a banner stored earlier', function (): void {
        Storage::fake(originalsDisk());
        Storage::fake(variantsDisk());
        $category = Category::factory()->create([Category::COLUMN_SLUG => 'skin-care']);
        (void) app(AttachImage::class)($category, Category::IMAGE_BANNER_MOBILE, testImage(800, 600, 'jpg'));

        $this->get($category->url())->assertOk()
            ->assertSee('<meta property="og:image" content="'.url('/brand/hutana-share.png?v='), false);
    });

    it('shares a category as the photo of the first product on its list', function (): void {
        Storage::fake(originalsDisk());
        Storage::fake(variantsDisk());
        $category = Category::factory()->create([Category::COLUMN_SLUG => 'skin-care']);
        $product = sellableProduct('urea-cream');
        $product->forceFill([Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId()])->save();
        /** @var Media $photo */
        $photo = app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200))->fresh();

        $this->get($category->url())->assertOk()
            ->assertSee('<meta property="og:image" content="'.url($photo->shareUrl()).'">', false)
            ->assertSee('<meta property="og:image:alt" content="کرم اوره">', false);
    });

    it('shares a filtered list with its filters in the preview and its own address, keeping the clean canonical', function (): void {
        sellableProduct('urea-cream');

        $this->get('/products?off=20&stock=1&utm_source=telegram')->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('products.index').'">', false)
            ->assertSee('<meta property="og:title" content="همه کالاها · ۲۰٪ تخفیف و بیشتر · فقط موجود">', false)
            ->assertSee('<meta property="og:description" content="فیلتر: ۲۰٪ تخفیف و بیشتر، فقط موجود.', false)
            ->assertSee('<meta property="og:url" content="'.e(route('products.index').'?off=20&stock=1').'">', false);

        $this->get('/products')->assertOk()
            ->assertSee('<meta property="og:title" content="همه کالاها">', false)
            ->assertSee('<meta property="og:url" content="'.route('products.index').'">', false);
    });

    it('cuts a long description at a word without breaking a letter', function (): void {
        $description = SeoText::description(str_repeat('نگاهی ', 40));

        expect(mb_check_encoding($description, 'UTF-8'))->toBeTrue()
            ->and($description)->toEndWith('نگاهی…')
            ->and(mb_strlen($description))->toBeLessThanOrEqual(SeoText::DESCRIPTION_LENGTH + 1);
    });

    it('keeps a category or brand with no product for sale out of search results, until it has one', function (): void {
        $category = Category::factory()->create([Category::COLUMN_SLUG => 'empty-shelf']);
        $brand = Brand::factory()->create([Brand::COLUMN_SLUG => 'empty-brand']);

        $this->get($category->url())->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get(route('brands.show', $brand))->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);

        sellableProduct('now-on-sale')->forceFill([Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId(), Product::COLUMN_BRAND_ID => $brand->getId()])->save();

        $this->get($category->url())->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false);
        $this->get(route('brands.show', $brand))->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false);
    });
});

describe('sitemap and robots', function (): void {
    it('maps the store for AI agents in /llms.txt, only brands and categories with products for sale', function (): void {
        $category = Category::factory()->create([Category::COLUMN_NAME_FA => 'مراقبت پوست', Category::COLUMN_SLUG => 'skin-care']);
        $brand = Brand::factory()->create([Brand::COLUMN_NAME_FA => 'شیلاندر', Brand::COLUMN_SLUG => 'shilander']);
        Brand::factory()->create([Brand::COLUMN_NAME_FA => 'برند خالی', Brand::COLUMN_SLUG => 'empty-brand']);
        sellableProduct('urea-cream')->forceFill([Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId(), Product::COLUMN_BRAND_ID => $brand->getId()])->save();
        CategoryTree::forget();

        $this->get('/llms.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee(['# هوتانا (Hutana)', '## برندها', '[شیلاندر', route('brands.show', $brand), '## Optional', route('seo.sitemap')], false)
            ->assertDontSee('برند خالی');
    });

    it('lists the sections and the product files in the sitemap index', function (): void {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee([route('seo.sitemap.section', 'brands'), route('seo.sitemap.products', 1)], false);
    });

    it('lists the fixed pages without the pharmacist and deals pages', function (): void {
        $this->get('/sitemaps/pages.xml')
            ->assertOk()
            ->assertSee([route('home'), route('faq'), route('contact')], false)
            ->assertDontSee([route('pharmacist'), route('deals')], false);
    });

    it('lists only products for sale, and only active brands and categories that have one', function (): void {
        $brand = Brand::factory()->create([Brand::COLUMN_SLUG => 'shown-brand']);
        $category = Category::factory()->create([Category::COLUMN_SLUG => 'shown-category']);
        sellableProduct('on-sale')->forceFill([Product::COLUMN_BRAND_ID => $brand->getId(), Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId()])->save();
        Product::factory()->withVariants()->create([Product::COLUMN_SLUG => 'draft-one', Product::COLUMN_STATUS => ProductStatus::Draft]);
        Brand::factory()->inactive()->create([Brand::COLUMN_SLUG => 'hidden-brand']);
        Brand::factory()->create([Brand::COLUMN_SLUG => 'empty-brand']);
        Category::factory()->create([Category::COLUMN_SLUG => 'empty-category']);

        $this->get('/sitemaps/products-1.xml')->assertOk()->assertSee(route('products.show', 'on-sale'), false)->assertDontSee('draft-one');
        $this->get('/sitemaps/brands.xml')->assertOk()->assertSee('shown-brand')->assertDontSee(['hidden-brand', 'empty-brand']);
        $this->get('/sitemaps/categories.xml')->assertOk()->assertSee('shown-category')->assertDontSee('empty-category');
        $this->get('/sitemaps/unknown.xml')->assertNotFound();
    });

    it('reads products from the search index when search runs on Meilisearch', function (): void {
        useSearchIndex();
        sellableProduct('indexed-on-sale');
        Product::factory()->withVariants()->create([Product::COLUMN_SLUG => 'indexed-draft', Product::COLUMN_STATUS => ProductStatus::Draft]);
        indexProductsForSearch();

        $this->get('/sitemaps/products-1.xml')->assertOk()->assertSee('indexed-on-sale')->assertDontSee('indexed-draft');
    });

    it('closes everything to robots outside production, and only the private areas in production', function (): void {
        $this->get('/robots.txt')->assertOk()->assertSeeText("User-agent: *\nDisallow: /", false)->assertDontSee('Sitemap:');

        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertOk()->assertSee(['Disallow: /admin', 'Disallow: /account', 'Sitemap: '.route('seo.sitemap')]);
    });
});

describe('redirects', function (): void {
    it('sends a product\'s old address to the new one with a 301 when its slug changes, keeping the query string', function (): void {
        $product = sellableProduct('old-name');

        $product->setSlug('new-name')->save();

        $this->get('/products/old-name?ref=sms')->assertStatus(301)->assertRedirect('/products/new-name?ref=sms');
        expect(SeoRedirect::query()->sole()->getSource())->toBe(RedirectSource::Slug);
    });

    it('drops the redirect when an old address is used again', function (): void {
        $product = sellableProduct('first');
        $product->setSlug('second')->save();
        $product->setSlug('first')->save();

        $this->get('/products/first')->assertOk();
    });

    it('sends old redirects straight to the newest address, without chains', function (): void {
        app(SaveRedirect::class)(new SeoRedirectData('/a', '/b', 301));
        app(SaveRedirect::class)(new SeoRedirectData('/b', '/c', 301));

        $this->get('/a')->assertRedirect('/c');
        expect(SeoRedirect::query()->where(SeoRedirect::COLUMN_FROM_PATH, '/a')->value(SeoRedirect::COLUMN_TO_PATH))->toBe('/c');
    });

    it('refuses a loop, the home page and the admin', function (string $from, string $to): void {
        app(SaveRedirect::class)(new SeoRedirectData('/x', '/y', 301));

        expect(fn () => app(SaveRedirect::class)(new SeoRedirectData($from, $to, 301)))->toThrow(RedirectRefused::class);
    })->with([
        'loop' => ['/y', '/x'],
        'home' => ['/', '/products'],
        'admin' => ['/admin/products', '/products'],
    ]);
});

describe('crawlable list pages', function (): void {
    beforeEach(function (): void {
        foreach (range(1, 25) as $number) {
            sellableProduct('product-'.$number);
        }
    });

    it('links the next page for search engines on the unfiltered list, and opens ?page=N at its own 20', function (): void {
        $this->get('/products')->assertOk()->assertSee('href="'.route('products.index').'?page=2" rel="next"', false);

        $this->get('/products?page=2')->assertOk()
            ->assertDontSee('rel="next"', false)
            ->assertSee('href="'.route('products.index').'" rel="prev"', false)
            ->assertSee('<link rel="canonical" href="'.route('products.index').'?page=2">', false)
            ->assertSee('<title>همه کالاها - صفحه ۲ | ', false);
    });

    it('answers not found for a page past the end of the list', function (): void {
        $this->get('/products?page=3')->assertNotFound();
    });

    it('adds no next-page link to a filtered list', function (): void {
        livewire(ProductListingComponent::class)->set('inStock', true)->assertDontSeeHtml('rel="next"');
    });
});
