<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\FlashDeal;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Content\Database\Seeders\DraftPagesSeeder;
use App\Modules\Content\Database\Seeders\MenusSeeder;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Queries\MenuLinks;

use function Pest\Livewire\livewire;

it('sends the old brand list to the product list', function (): void {
    $this->get('/brands')->assertMovedPermanently()->assertRedirect('/products');
});

it('lists the active brands with a product for sale in the header and mobile menus, in Persian order, each to its brand page', function (): void {
    $this->seed(DraftPagesSeeder::class);
    $this->seed(MenusSeeder::class);
    $forSale = fn (Brand $brand): Brand => tap($brand, fn (Brand $brand) => ProductVariant::factory()->for(Product::factory()->active()->for($brand)->create())->create());
    $cinere = $forSale(Brand::factory()->create([Brand::COLUMN_NAME_FA => 'سینره']));
    $arden = $forSale(Brand::factory()->create([Brand::COLUMN_NAME_FA => 'آردن']));
    $forSale(Brand::factory()->inactive()->create([Brand::COLUMN_NAME_FA => 'برند غیرفعال']));
    Product::factory()->for(Brand::factory()->create([Brand::COLUMN_NAME_FA => 'برند پیش‌نویس']))->create();
    Brand::factory()->create([Brand::COLUMN_NAME_FA => 'برند بی‌کالا']);

    $header = (string) $this->blade('<x-catalog::category-nav :links="$links" />', ['links' => app(MenuLinks::class)->for(MenuLocation::Header)['links']]);
    $mobile = view('components.layout.mobile-menu')->render();

    foreach ([$header, $mobile] as $html) {
        expect($html)->toMatch('/آردن.*سینره/su')
            ->toContain(e(route('brands.show', $arden->getSlug())), e(route('brands.show', $cinere->getSlug())))
            ->not->toContain(e(route('products.index', ['brand' => [$arden->getId()]])))
            ->not->toContain('برند غیرفعال')->not->toContain('برند پیش‌نویس')->not->toContain('برند بی‌کالا');
    }
});

it('shows the brand page by slug', function (): void {
    $brand = Brand::factory()->create([
        Brand::COLUMN_NAME_FA => 'اوسرین',
        Brand::COLUMN_SLUG => 'eucerin',
        Brand::COLUMN_COUNTRY => 'DE',
        Brand::COLUMN_SEO_TITLE => 'محصولات اوسرین',
    ]);

    $this->get(route('brands.show', $brand))
        ->assertOk()
        ->assertSee('<title>محصولات اوسرین', escape: false)
        ->assertSee('اوسرین')
        ->assertSee('آلمان');
});

it('finds a brand by its Persian slug', function (): void {
    Brand::factory()->create([Brand::COLUMN_NAME_FA => 'سینره', Brand::COLUMN_SLUG => 'سینره']);

    $this->get('/brands/'.rawurlencode('سینره'))->assertOk()->assertSee('سینره');
});

it('does not show inactive, deleted or unknown brands', function (Closure $makeBrand): void {
    $makeBrand();

    $this->get('/brands/eucerin')->assertNotFound();
})->with([
    'inactive' => [fn () => Brand::factory()->inactive()->create([Brand::COLUMN_SLUG => 'eucerin'])],
    'deleted' => [fn () => Brand::factory()->create([Brand::COLUMN_SLUG => 'eucerin'])->delete()],
    'unknown' => [fn (): null => null],
]);

it('shows the brand description with its rich-editor formatting and without scripts', function (): void {
    $brand = Brand::factory()->create([
        Brand::COLUMN_SLUG => 'eucerin',
        Brand::COLUMN_DESCRIPTION => '<h2>درباره اوسرین</h2><p><em>از ۱۹۰۰</em></p><script>alert(1)</script>',
    ]);

    $this->get(route('brands.show', $brand))
        ->assertOk()
        ->assertSee(['<h2>درباره اوسرین</h2>', '<em>از ۱۹۰۰</em>'], false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows the brand description under the product list', function (): void {
    Brand::factory()->create([
        Brand::COLUMN_NAME_FA => 'اوسرین',
        Brand::COLUMN_SLUG => 'eucerin',
        Brand::COLUMN_DESCRIPTION => '<h2>درباره اوسرین</h2>',
    ]);

    livewire('catalog::brand-page', ['slug' => 'eucerin'])
        ->assertSeeHtmlInOrder(['<h1', 'catalog::product-listing', '<h2>درباره اوسرین</h2>']);
});

it('heads the product list filtered by one brand with its name and description, two lines and «مشاهده بیشتر»', function (): void {
    $brand = Brand::factory()->create([Brand::COLUMN_NAME_FA => 'اوسرین', Brand::COLUMN_DESCRIPTION => 'برند آلمانی مراقبت از پوست.']);
    $other = Brand::factory()->create();

    $this->get(route('products.index', ['brand' => [$brand->getId()]]))
        ->assertOk()
        ->assertSee(['اوسرین', 'برند آلمانی مراقبت از پوست.', 'مشاهده بیشتر'])
        ->assertSee('x-on:click="full = $refs.text.scrollHeight; expanded = ! expanded"', escape: false);

    livewire('catalog::product-index')
        ->assertSee('همه کالاها')
        ->dispatch('listing-filtered', brands: [(string) $brand->getId()])
        ->assertSee('برند آلمانی مراقبت از پوست.')
        ->dispatch('listing-filtered', brands: [$brand->getId(), $other->getId()])
        ->assertDontSee('برند آلمانی مراقبت از پوست.');
});

it('counts down to the deals\' end above the product list filtered to flash deals', function (): void {
    $this->freezeTime();
    $variant = ProductVariant::factory()->for(Product::factory()->active()->create())->create();
    FlashDeal::factory()->create([FlashDeal::COLUMN_VARIANT_ID => $variant->getId(), FlashDeal::COLUMN_ENDS_AT => now()->addHours(5)]);

    $this->get(route('products.index', ['deal' => 1]))
        ->assertOk()
        ->assertSee(['پیشنهاد لحظه‌ای', 'role="timer"'], false)
        ->assertSee(now()->addHours(5)->toIso8601String(), escape: false);

    $this->get(route('products.index'))->assertOk()->assertDontSee('role="timer"', false);

    livewire('catalog::product-index')
        ->dispatch('listing-filtered', flashDeal: true)
        ->assertSeeHtml('role="timer"')
        ->dispatch('listing-filtered', flashDeal: false)
        ->assertDontSee('role="timer"', false);
});
