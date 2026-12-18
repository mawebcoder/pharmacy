<?php

declare(strict_types=1);

use App\Modules\Catalog\Data\ProductVariantData;
use App\Modules\Catalog\Filament\Forms\BoxPriceCalculatorFields;
use App\Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use App\Modules\Catalog\Filament\Resources\Products\RelationManagers\PriceHistoryRelationManager;
use App\Modules\Catalog\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Pricing\Filament\Pages\PricingGuidePage;
use App\Modules\Pricing\Filament\Resources\Providers\Pages\CreateProvider;
use App\Modules\Pricing\Filament\Resources\Providers\Pages\ListProviders;
use App\Modules\Pricing\Filament\Resources\Providers\ProviderResource;
use App\Modules\Pricing\Livewire\PriceHistoryTable;
use App\Modules\Pricing\Models\Provider;
use App\Modules\Pricing\Models\VariantPrice;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
});

function signInAs(AdminRole $role): void
{
    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole($role)->create(), 'admin');
}

function skuForPricing(): ProductVariant
{
    return ProductVariant::factory()->for(Product::factory()->active())->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_PRICE => 9_990_000]);
}

describe('as a super admin', function (): void {
    beforeEach(function (): void {
        signInAs(AdminRole::SuperAdmin);
    });

    it('creates a supplier', function (): void {
        livewire(CreateProvider::class)
            ->fillForm([Provider::COLUMN_NAME => 'پخش سینا', Provider::COLUMN_PHONE => '۰۲۱۸۸۰۰۰۰۰۰'])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Provider::query()->sole())->getName()->toBe('پخش سینا')->getPhone()->toBe('02188000000')->isActive()->toBeTrue();
    });

    it('saves a SKU\'s box and selling prices from its form as a new price record', function (): void {
        $sku = skuForPricing();

        livewire(VariantsRelationManager::class, ['ownerRecord' => $sku->getProduct(), 'pageClass' => EditProduct::class])
            ->callAction(TestAction::make(EditAction::class)->table($sku), [
                ProductVariant::COLUMN_OFFICIAL_PRICE => '1,000,000',
                ProductVariantData::FIELD_SELLING_PRICE => '880,000',
            ])
            ->assertHasNoFormErrors();

        expect(VariantPrice::query()->sole())->getCompareAtPrice()->toBe(10_000_000)->getPrice()->toBe(8_800_000)
            ->and($sku->fresh()->getPrice())->toBe(8_800_000);
    });

    it('fills the selling price in from a typed discount %', function (): void {
        $sku = skuForPricing();

        livewire(VariantsRelationManager::class, ['ownerRecord' => $sku->getProduct(), 'pageClass' => EditProduct::class])
            ->mountAction(TestAction::make(EditAction::class)->table($sku))
            ->fillForm([ProductVariant::COLUMN_OFFICIAL_PRICE => '1,000,000', ProductVariantData::FIELD_DISCOUNT_PERCENT => 12])
            ->assertSchemaStateSet([ProductVariantData::FIELD_SELLING_PRICE => 880_000]);
    });

    it('fills the box price in from the net price and margin %, rounded up to 1,000 toman, after which the discount % applies', function (): void {
        $sku = skuForPricing();

        livewire(VariantsRelationManager::class, ['ownerRecord' => $sku->getProduct(), 'pageClass' => EditProduct::class])
            ->mountAction(TestAction::make(EditAction::class)->table($sku))
            ->assertFormFieldReadOnly(ProductVariant::COLUMN_OFFICIAL_PRICE)
            ->fillForm([BoxPriceCalculatorFields::NET_PRICE => '637,549', BoxPriceCalculatorFields::MARGIN_PERCENT => 15, ProductVariantData::FIELD_DISCOUNT_PERCENT => 10])
            ->assertSchemaStateSet([ProductVariant::COLUMN_OFFICIAL_PRICE => 734_000, ProductVariantData::FIELD_SELLING_PRICE => 660_000]);
    });

    it('saves a box price changed by hand after the calculation, and not the net price or margin', function (): void {
        $sku = skuForPricing();

        livewire(VariantsRelationManager::class, ['ownerRecord' => $sku->getProduct(), 'pageClass' => EditProduct::class])
            ->mountAction(TestAction::make(EditAction::class)->table($sku))
            ->fillForm([BoxPriceCalculatorFields::NET_PRICE => '637,549', BoxPriceCalculatorFields::MARGIN_PERCENT => 15])
            ->fillForm([ProductVariant::COLUMN_OFFICIAL_PRICE => '750,000', ProductVariantData::FIELD_SELLING_PRICE => null])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        expect(VariantPrice::query()->sole())->getCompareAtPrice()->toBe(7_500_000)->getPrice()->toBe(7_500_000);
    });

    it('refuses a selling price above the box price and writes no record', function (): void {
        $sku = skuForPricing();

        livewire(VariantsRelationManager::class, ['ownerRecord' => $sku->getProduct(), 'pageClass' => EditProduct::class])
            ->callAction(TestAction::make(EditAction::class)->table($sku), [
                ProductVariant::COLUMN_OFFICIAL_PRICE => '1,000,000',
                ProductVariantData::FIELD_SELLING_PRICE => '1,100,000',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('قیمت فروش (۱٬۱۰۰٬۰۰۰ تومان) نمی‌تواند بیشتر از قیمت روی جعبه (۱٬۰۰۰٬۰۰۰ تومان) باشد.');

        expect(VariantPrice::query()->count())->toBe(0);
    });

    it('lists the SKU price records in the history table', function (): void {
        $sku = skuForPricing();
        $record = VariantPrice::factory()->create([VariantPrice::COLUMN_VARIANT_ID => $sku->getId()]);

        livewire(PriceHistoryTable::class, ['variant' => $sku->getId()])->assertCanSeeTableRecords([$record]);
    });

    it('lists the price records of every SKU of the product, deleted SKUs included, on the product page', function (): void {
        $sku = skuForPricing();
        $deletedSku = ProductVariant::factory()->for($sku->getProduct())->create();
        $otherProductSku = skuForPricing();
        $record = VariantPrice::factory()->create([VariantPrice::COLUMN_VARIANT_ID => $sku->getId()]);
        $deletedSkuRecord = VariantPrice::factory()->create([VariantPrice::COLUMN_VARIANT_ID => $deletedSku->getId()]);
        $otherProductRecord = VariantPrice::factory()->create([VariantPrice::COLUMN_VARIANT_ID => $otherProductSku->getId()]);
        $deletedSku->delete();

        livewire(PriceHistoryRelationManager::class, ['ownerRecord' => $sku->getProduct(), 'pageClass' => EditProduct::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$deletedSkuRecord, $record], inOrder: true)
            ->assertCanNotSeeTableRecords([$otherProductRecord])
            ->filterTable(VariantPrice::COLUMN_VARIANT_ID, $sku->getId())
            ->assertCanSeeTableRecords([$record])
            ->assertCanNotSeeTableRecords([$deletedSkuRecord]);
    });
});

it('keeps the supplier list from a content editor', function (): void {
    signInAs(AdminRole::ContentEditor);

    livewire(ListProviders::class)->assertForbidden();
});

it('shows the pricing guide to every admin, with links only to pages they can open', function (AdminRole $role, bool $seesSupplierLinks): void {
    signInAs($role);

    $page = livewire(PricingGuidePage::class)->assertOk()->assertSee('جدول قیمت‌ها')->assertSee('سند خرید: تأمین‌کننده و قیمت خرید');

    $seesSupplierLinks
        ? $page->assertSee(ProviderResource::getUrl())
        : $page->assertDontSee(ProviderResource::getUrl());
})->with([
    'super admin' => [AdminRole::SuperAdmin, true],
    'content editor' => [AdminRole::ContentEditor, false],
]);
