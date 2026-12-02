<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use App\Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Queries\AdminOptions;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event;

use function Pest\Livewire\livewire;

/*
| The product score (owner, 2026-12-02): typed by an admin in the form or the table, it ranks lists after stock, units
| sold breaking ties; admin pickers list the highest-scored first, with units sold and «ناموجود».
*/

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
});

it('sets the score in the product form and in the table, re-indexing the product, and sorts the table by it', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    Event::fake([ProductsSearchFieldsChanged::class]);
    [$low, $high] = Product::factory()->withVariants()->count(2)->create()->all();

    livewire(EditProduct::class, ['record' => $low->getRouteKey()])->fillForm([Product::COLUMN_SCORE => 3])->call('save')->assertHasNoFormErrors();
    livewire(ListProducts::class)->call('updateTableColumnState', Product::COLUMN_SCORE, (string) $high->getKey(), '40');

    expect($low->fresh()->getScore())->toBe(3)->and($high->fresh()->getScore())->toBe(40);
    Event::assertDispatched(ProductsSearchFieldsChanged::class, fn (ProductsSearchFieldsChanged $event): bool => $event->productIds === [$high->getId()]);
    livewire(ListProducts::class)->sortTable(Product::COLUMN_SCORE, 'desc')->assertCanSeeTableRecords([$high, $low], inOrder: true);
});

it('keeps the score read-only in the table for admins who cannot edit products', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::Operator)->create(), 'admin');
    $product = Product::factory()->withVariants()->create();

    livewire(ListProducts::class)->assertTableColumnExists(Product::COLUMN_SCORE, fn ($column): bool => $column->isDisabled(), $product);
});

it('shows the best-selling in-stock SKU when the admin\'s choice is out of stock', function (): void {
    $product = Product::factory()->create();
    $chosen = ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_STOCK_STATUS => StockStatus::OutOfStock]);
    ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_UNITS_SOLD => 2]);
    $bestSelling = ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_UNITS_SOLD => 9]);
    $product->setDefaultVariantId($chosen->getId())->save();

    expect($product->fresh()->getDefaultVariant()?->getId())->toBe($bestSelling->getId());

    $chosen->setStockStatus(StockStatus::Available)->save();
    expect($product->fresh()->getDefaultVariant()?->getId())->toBe($chosen->getId());
});

it('lists SKUs in admin pickers by score, with units sold and «ناموجود», out of stock still offered', function (): void {
    $low = ProductVariant::factory()->for(Product::factory()->create([Product::COLUMN_NAME_FA => 'کرم الف', Product::COLUMN_SCORE => 1]))->create([ProductVariant::COLUMN_UNITS_SOLD => 12]);
    $high = ProductVariant::factory()->for(Product::factory()->create([Product::COLUMN_NAME_FA => 'کرم ب', Product::COLUMN_SCORE => 9]))->create([ProductVariant::COLUMN_STOCK_STATUS => StockStatus::OutOfStock]);

    $options = app(AdminOptions::class)->search('sku', 'کرم');

    expect(array_keys($options))->toBe([$high->getId(), $low->getId()])
        ->and($options[$high->getId()])->toContain('ناموجود')->toContain('امتیاز ۹')
        ->and($options[$low->getId()])->toContain('فروش ۱۲')->not->toContain('ناموجود');
});
