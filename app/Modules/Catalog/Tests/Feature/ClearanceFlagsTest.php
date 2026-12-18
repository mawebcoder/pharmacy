<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\SaveProductVariant;
use App\Modules\Catalog\Data\ProductVariantData;
use App\Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Queries\ProductListing;
use App\Modules\Catalog\Support\ProductCardData;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

/*
| «زودمصرف» on the SKU (owner, 2026-12-17; SKUs have no suppliers): the admin marks the SKU with its expiry date; the
| badge, the reason strip and the expiry date on the product page follow it.
*/

beforeEach(function (): void {
    $this->product = Product::factory()->active()->create([Product::COLUMN_SLUG => 'near-expiry-cream']);
    $this->variant = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null]);
});

it('is «زودمصرف» with its expiry date while the admin marks the SKU', function (): void {
    $mark = fn (bool $nearExpiry): ProductVariant => app(SaveProductVariant::class)($this->product, ProductVariantData::fromArray([
        ProductVariant::COLUMN_TITLE_FA => $this->variant->getTitleFa(),
        ProductVariant::COLUMN_WEIGHT_G => 120,
        ProductVariant::COLUMN_IS_NEAR_EXPIRY => $nearExpiry,
        ProductVariant::COLUMN_EXPIRY_DATE => '2027-02-10',
    ]), $this->variant);

    $mark(true);
    expect($this->variant->fresh())->isNearExpiry()->toBeTrue()->getExpiryDate()?->toDateString()->toBe('2027-02-10');

    $mark(false);
    expect($this->variant->fresh())->isNearExpiry()->toBeFalse()->getExpiryDate()->toBeNull();
});

it('always shows «زودمصرف» on a card, with why it is discounted, even when it also has a discount', function (): void {
    $this->variant->setNearExpiry(true, CarbonImmutable::parse('2027-02-10'))->setPrice(1_000_000)->setSalePrice(850_000)->save();
    $card = ProductCardData::for($this->product->fresh());

    expect($card->badge)->toBe('زودمصرف')->and($card->nearExpiry)->toBeTrue();

    $this->blade('<x-catalog::product-card :product="$product" />', ['product' => $this->product->fresh()->load(ProductListing::CARD_RELATIONS)])
        ->assertSee(['زودمصرف', 'انقضای نزدیک؛ دلیل تخفیف']);
});

it('shows the selling supplier\'s expiry date and why it is discounted on the product page', function (): void {
    $this->product->setMinShelfLifeMonths(6)->save();
    $this->variant->setNearExpiry(true, CarbonImmutable::parse('2027-03-21'))->save();

    livewire('catalog::product-page', ['slug' => 'near-expiry-cream'])
        ->assertSeeInOrder(['زودمصرف:', 'تاریخ انقضای این کالا', 'یکم فروردین ۱۴۰۶', 'است و به همین دلیل با تخفیف عرضه می‌شود.'])
        ->assertSee('تاریخ انقضا')
        ->assertDontSee('تضمین اعتبار');
});

it('filters the admin product list to products with a «زودمصرف» SKU', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    $this->variant->setNearExpiry(true, CarbonImmutable::parse('2027-02-10'))->save();
    $sound = Product::factory()->create();
    ProductVariant::factory()->for($sound)->create();

    livewire(ListProducts::class)
        ->filterTable('near_expiry')
        ->assertCanSeeTableRecords([$this->product])
        ->assertCanNotSeeTableRecords([$sound]);
});
