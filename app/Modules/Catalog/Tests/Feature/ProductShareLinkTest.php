<?php

declare(strict_types=1);

use App\Modules\Catalog\Database\Seeders\ProductShareCodesSeeder;
use App\Modules\Catalog\Models\Product;

it('gives a new product a random share code, never its id', function (): void {
    $product = Product::factory()->create();

    expect($product->getShareCode())->toMatch('/^[a-z2-9]{'.Product::SHARE_CODE_LENGTH.'}$/')
        ->and($product->shareUrl())->toBe(route('products.short', $product->getShareCode()))
        ->and($product->shareUrl())->not->toContain('/'.$product->getId());
});

it('sends the short link to the product page for good', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_SLUG => 'urea-cream']);

    $this->get('/p/'.$product->getShareCode())->assertMovedPermanently()->assertRedirect('/products/urea-cream');
});

it('still sends the first short addresses by slug to the product page', function (): void {
    $this->get('/p/urea-cream')->assertMovedPermanently()->assertRedirect('/products/urea-cream');
});

it('gives products without a share code one, and keeps the codes they have', function (): void {
    $kept = Product::factory()->create();
    $missing = Product::factory()->create();
    $missing->setShareCode(null)->saveQuietly();
    $code = $kept->getShareCode();

    $this->seed(ProductShareCodesSeeder::class);

    expect($kept->refresh()->getShareCode())->toBe($code)
        ->and($missing->refresh()->getShareCode())->toMatch('/^[a-z2-9]{'.Product::SHARE_CODE_LENGTH.'}$/');
});

it('shares the product\'s short link from the product page, while the canonical stays the full address', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_SLUG => 'urea-cream']);

    $this->get('/products/urea-cream')
        ->assertOk()
        ->assertSee('aria-label="اشتراک‌گذاری"', false)
        ->assertSee('data-share-url="'.$product->shareUrl().'"', false)
        ->assertSee('<link rel="canonical" href="'.route('products.show', 'urea-cream').'">', false);
});
