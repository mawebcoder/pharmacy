<?php

declare(strict_types=1);

use App\Modules\Content\Database\Seeders\DraftPagesSeeder;
use App\Modules\Content\Database\Seeders\MenusSeeder;

beforeEach(function (): void {
    // Starting data the migrations no longer insert (owner, 2026-11-17).
    $this->seed(DraftPagesSeeder::class);
    $this->seed(MenusSeeder::class);
});

it('serves the service worker uncached, with the offline page and the build files to keep', function (): void {
    $buildFile = '/build/assets/'.basename((string) collect(glob(public_path('build/assets/*.css')))->first());

    $response = $this->get('/sw.js');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/javascript; charset=UTF-8')
        ->assertSee('const OFFLINE_URL = "/offline";', false)
        ->assertSee($buildFile, false)
        ->assertSee('caches.match(OFFLINE_URL)', false);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('shows a branded Persian offline page that search engines skip', function (): void {
    $this->get('/offline')
        ->assertOk()
        ->assertSee('<html lang="fa" dir="rtl">', false)
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertSee('اتصال اینترنت برقرار نیست')
        ->assertSee('تلاش دوباره');
});

it('gives storefront pages the app tags, the versioned service worker and the install banner', function (): void {
    $response = $this->get('/');

    preg_match('#<meta name="service-worker" content="(/sw\.js\?v=[0-9a-f]{8})">#', $response->getContent(), $serviceWorker);

    $response->assertOk()
        ->assertSee('<meta name="apple-mobile-web-app-capable" content="yes">', false)
        ->assertSee('<meta name="apple-mobile-web-app-title" content="هوتانا">', false)
        ->assertSee('نصب اپلیکیشن هوتانا');

    expect($serviceWorker)->not->toBeEmpty();
    $this->get($serviceWorker[1])->assertOk();
});

it('offers «نصب اپلیکیشن» in the footer and the menu whenever the browser can install', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('x-show="$store.installApp.available"', false)
        ->assertSee('x-on:click="$store.installApp.ask()"', false)
        ->assertSee('$store.installApp.ask()" class="flex min-h-12', false);
});

it('keeps the install banner off the cart, the way to a purchase', function (): void {
    $this->get('/cart')
        ->assertOk()
        ->assertSee('<meta name="service-worker"', false)
        ->assertDontSee('نصب اپلیکیشن');
});

it('keeps the app tags out of the admin panel', function (): void {
    $this->get('/admin/login')
        ->assertOk()
        ->assertDontSee('<meta name="service-worker"', false)
        ->assertDontSee('apple-mobile-web-app-capable', false);
});
