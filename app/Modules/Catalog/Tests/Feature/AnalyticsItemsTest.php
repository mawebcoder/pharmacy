<?php

declare(strict_types=1);

use App\Modules\Cart\Livewire\CartState;
use App\Modules\Catalog\Livewire\ProductListing as ProductListingComponent;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use Livewire\Features\SupportTesting\Testable;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    config(['services.google_tag_manager.container_id' => 'GTM-TEST']);
    $category = Category::factory()->create([Category::COLUMN_NAME_FA => 'مراقبت پوست']);
    $this->product = Product::factory()->active()->create([
        Product::COLUMN_SLUG => 'urea-cream',
        Product::COLUMN_BRAND_ID => Brand::factory()->create([Brand::COLUMN_NAME_FA => 'اوسرین'])->getId(),
        Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId(),
        Product::COLUMN_PRIMARY_SUBCATEGORY_ID => Subcategory::factory()->for($category)->create([Subcategory::COLUMN_NAME_FA => 'کرم مرطوب‌کننده'])->getId(),
    ]);
    $this->sku = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_PRICE => 1_000_000]);
});

/**
 * The first item of the last GA4 event of this name the component sent.
 *
 * @return array<string, string|int>|null
 */
function sentAnalyticsItem(Testable $component, string $event): ?array
{
    return collect($component->effects['dispatches'] ?? [])
        ->filter(fn (array $dispatch): bool => $dispatch['name'] === 'analytics' && $dispatch['params']['name'] === $event)
        ->last()['params']['params']['items'][0] ?? null;
}

const SENT_BRAND_AND_CATEGORIES = ['item_brand' => 'اوسرین', 'item_category' => 'مراقبت پوست', 'item_category2' => 'کرم مرطوب‌کننده'];

it('sends the brand and categories with add_to_cart', function (): void {
    $cart = livewire(CartState::class)->dispatch('cart-add', variantId: $this->sku->getId());

    expect(sentAnalyticsItem($cart, 'add_to_cart'))->toMatchArray(SENT_BRAND_AND_CATEGORIES);
});

it('keeps the brand and categories in view_item after another SKU is picked', function (): void {
    $other = ProductVariant::factory()->for($this->product)->create();

    $page = livewire('catalog::product-page', ['slug' => 'urea-cream'])->set('variantId', $other->getId());

    expect(sentAnalyticsItem($page, 'view_item'))->toMatchArray(['item_id' => $other->getSku(), ...SENT_BRAND_AND_CATEGORIES]);
});

it('sends the brand and categories with view_item_list', function (): void {
    useSearchIndex();
    indexProductsForSearch();

    $listing = livewire(ProductListingComponent::class);

    expect(sentAnalyticsItem($listing, 'view_item_list'))->toMatchArray(SENT_BRAND_AND_CATEGORIES);
});
