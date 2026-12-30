<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Content\Database\Seeders\DraftPagesSeeder;
use App\Modules\Content\Database\Seeders\MenusSeeder;
use App\Modules\Content\Models\Page;
use App\Modules\Identity\Models\Customer;

beforeEach(function (): void {
    // Starting data the migrations no longer insert (owner, 2026-11-17).
    $this->seed(DraftPagesSeeder::class);
    $this->seed(MenusSeeder::class);
});

it('renders the home page right-to-left in Persian inside the storefront layout', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<html lang="fa" dir="rtl"', false)
        ->assertSee('<title>خرید آنلاین محصولات آرایشی، بهداشتی و مکمل | هوتانا</title>', false)
        ->assertSee('پرش به محتوای اصلی')
        ->assertSee('role="search"', false)
        ->assertSee('ضمانت بازگشت');
});

it('loads only the TallStackUI scripts the storefront uses', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('/tallstackui/script/tallstackui-', false)
        ->assertDontSee('/tallstackui/script/tallstackui-select-', false)
        ->assertDontSee('/tallstackui/script/tallstackui-editor-', false)
        ->assertDontSee('/tallstackui/script/tallstackui-chart-', false);
});

it('links the site icons and the app manifest with a hash of their contents, so a new icon gets past the CDN and browser caches', function (): void {
    $version = fn (string $file): string => substr((string) hash_file('xxh3', public_path($file)), 0, 8);

    $this->get('/')
        ->assertOk()
        ->assertSee('<link rel="icon" href="/favicon.ico?v='.$version('favicon.ico').'" sizes="48x48">', false)
        ->assertSee('<link rel="icon" href="/favicon.svg?v='.$version('favicon.svg').'" type="image/svg+xml">', false)
        ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png?v='.$version('apple-touch-icon.png').'">', false)
        ->assertSee('<link rel="manifest" href="/manifest.webmanifest?v='.$version('manifest.webmanifest').'">', false);
});

it('gives iPhones and iPads a brand launch screen for every screen size, each with its image in public/splash', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match_all('/<link rel="apple-touch-startup-image" media="[^"]+" href="\/(splash\/apple-splash-(\d+)x(\d+)\.png)\?v=\d+">/', $html, $links, PREG_SET_ORDER);

    expect($links)->toHaveCount(31)
        ->and($html)->toContain('media="screen and (device-width: 393px) and (device-height: 852px) and (-webkit-device-pixel-ratio: 3) and (orientation: portrait)" href="/splash/apple-splash-1179x2556.png?v=')
        ->and($html)->toContain('media="screen and (device-width: 820px) and (device-height: 1180px) and (-webkit-device-pixel-ratio: 2) and (orientation: landscape)" href="/splash/apple-splash-2360x1640.png?v=');

    foreach ($links as [, $file, $width, $height]) {
        expect(public_path($file))->toBeFile()
            ->and(array_slice(getimagesize(public_path($file)), 0, 2))->toBe([(int) $width, (int) $height]);
    }
});

it('shows the five bottom navigation items and marks the current page', function (): void {
    // Guests see «ورود» in place of «حساب من» (S19).
    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['خانه', 'دسته‌ها', 'جستجو', 'سبد خرید', 'ورود'])
        ->assertSee('aria-current="page"', false);
});

it('gives the desktop and mobile search fields their own labels', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('for="site-search"', false)
        ->assertSee('for="site-search-mobile"', false);
});

it('does not serve the design-system gallery outside the local environment', function (): void {
    $this->get('/dev/ui')->assertNotFound();
});

it('lists the account pages, orders included, in the signed-in header menu', function (): void {
    $this->actingAs(Customer::factory()->create(), 'customer')
        ->get('/')
        ->assertOk()
        ->assertSee('href="'.route('account.orders').'" wire:navigate role="menuitem"', false)
        ->assertSeeInOrder(['حساب من', 'سفارش‌ها', 'آدرس‌ها', 'علاقه‌مندی‌ها', 'اطلاعات حساب', 'خروج']);
});

it('hides the footer on phones on the cart and the checkout steps, and on product lists', function (): void {
    $phonesOnly = '<div class="hidden md:block">';

    $this->get('/')->assertOk()->assertSee('<footer', false)->assertDontSee($phonesOnly, false);
    $this->get('/cart')->assertOk()->assertSee('<footer', false)->assertSee($phonesOnly, false);
});

it('shows only the sign-in card on phones: no header, footer or bottom navigation, and no scrolling', function (): void {
    $this->get('/login')->assertOk()
        ->assertSee('max-md:h-dvh max-md:min-h-0 max-md:overflow-hidden', false)
        ->assertSee('border-line-200/70 max-xl:[html[data-search-open]_&]:z-[70] max-md:hidden', false)
        ->assertSee('<div class="hidden md:block">', false)
        ->assertDontSee('aria-label="منوی اصلی"', false);

    $this->get('/')->assertOk()->assertSee('aria-label="منوی اصلی"', false)->assertDontSee('max-md:overflow-hidden', false);
});

it('shows only the order tracking card on phones, but lets it scroll for the order found', function (): void {
    $this->get(route('orders.track'))->assertOk()
        ->assertSee('border-line-200/70 max-xl:[html[data-search-open]_&]:z-[70] max-md:hidden', false)
        ->assertSee('<div class="hidden md:block">', false)
        ->assertSee('max-md:min-h-dvh', false)
        ->assertDontSee('aria-label="منوی اصلی"', false)
        ->assertDontSee('max-md:overflow-hidden', false);
});

it('keeps sign-in, or the account menu, in the compact phone header of product lists', function (): void {
    $this->get('/products')->assertOk()
        ->assertSee('<a href="'.route('login').'" class="flex h-11 items-center gap-2 rounded-full px-2 text-ink-900 hover:bg-surface-50 xl:px-3" aria-label="ورود یا ثبت‌نام">', false);

    $this->actingAs(Customer::factory()->create(), 'customer')
        ->get('/products')->assertOk()
        ->assertSee('<div class="relative" x-data="{ open: false }"', false)
        ->assertSee(route('account.orders'), false);
});

it('keeps the footer of product lists for larger screens only, as the list keeps loading as it scrolls', function (): void {
    $phonesOnly = '<div class="hidden md:block">';
    $category = Category::factory()->create();

    $this->get('/products')->assertOk()->assertSee('<footer', false)->assertSee($phonesOnly, false);
    $this->get($category->url())->assertOk()->assertSee('<footer', false)->assertSee($phonesOnly, false);
    $this->get('/deals')->assertOk()->assertSee($phonesOnly, false);
    $this->get('/search?q=کرم')->assertOk()->assertSee($phonesOnly, false);
    $this->get('/search')->assertOk()->assertDontSee($phonesOnly, false);
});

it('puts «همه کالاها» and «برندها» in the category bar, and «درباره ما» only once that page is live', function (): void {
    Category::factory()->create();
    $about = Page::query()->where(Page::COLUMN_SLUG, 'about')->sole();

    $this->get('/')->assertOk()
        ->assertSeeInOrder(['همه کالاها', 'برندها'])
        ->assertSee(route('products.index'), escape: false)
        ->assertDontSee($about->url(), escape: false);

    $about->setIsActive(true)->save();

    $this->get('/')->assertOk()->assertSeeInOrder(['برندها', 'درباره ما'])->assertSee($about->url(), escape: false);
});
