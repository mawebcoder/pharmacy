<?php

declare(strict_types=1);

use App\Modules\Cart\Actions\AddToCart;
use App\Modules\Cart\Data\CartOwnerData;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Checkout\Livewire\ProductDelivery;
use App\Modules\Identity\Models\Address;
use App\Modules\Identity\Models\Customer;
use App\Modules\Locations\Models\City;
use App\Modules\Locations\Models\Province;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Pricing\Models\VariantPrice;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Support\DeliveryTime;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->province = Province::factory()->create([Province::COLUMN_ID => 8, Province::COLUMN_NAME_FA => 'تهران']);
    $this->tehran = City::factory()->for($this->province)->deliveryEnabled()->create([City::COLUMN_ID => DeliveryTime::TEHRAN_CITY_ID, City::COLUMN_NAME_FA => 'تهران']);
    $this->shiraz = City::factory()->for(Province::factory()->create([Province::COLUMN_NAME_FA => 'فارس']))->deliveryEnabled()->create([City::COLUMN_NAME_FA => 'شیراز']);
    $this->customer = Customer::factory()->named()->create();
    app(SaveStoreSettings::class)([StoreSettings::SHIPPING_FLAT_RATE => 500_000, StoreSettings::FREE_SHIPPING_THRESHOLD => 50_000_000]);
});

function deliverySku(int $price): ProductVariant
{
    $variant = ProductVariant::factory()
        ->for(Product::factory()->active()->create())
        ->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_PRICE => $price, ProductVariant::COLUMN_STOCK_STATUS => StockStatus::Available]);

    VariantPrice::factory()->create([
        VariantPrice::COLUMN_VARIANT_ID => $variant->getId(),
        VariantPrice::COLUMN_PRICE => $price,
        VariantPrice::COLUMN_REASON => PriceChangeReason::Initial,
    ]);

    return $variant;
}

it('tells a guest the delivery times and that shipping is worked out at checkout while no approximate price is set', function (): void {
    livewire(ProductDelivery::class, ['variantId' => deliverySku(1_000_000)->getId()])
        ->assertSee(['تهران و کرج: ۱ تا ۳ روز کاری', 'سایر شهرها: ۲ تا ۴ روز کاری', 'هزینه ارسال بر اساس شهر و وزن سفارش، در مرحلهٔ پرداخت محاسبه می‌شود.', 'انتخاب شهر'])
        ->assertDontSee('حدود');
});

it('shows a guest the approximate prices from the store settings, without asking Tipax', function (): void {
    Http::fake();
    app(SaveStoreSettings::class)([StoreSettings::SHIPPING_ESTIMATE_TEHRAN_KARAJ => 600_000, StoreSettings::SHIPPING_ESTIMATE_OTHER_CITIES => 900_000]);

    livewire(ProductDelivery::class, ['variantId' => deliverySku(1_000_000)->getId()])
        ->assertSee(['تهران و کرج: ۱ تا ۳ روز کاری، حدود '.Toman::format(600_000), 'سایر شهرها: ۲ تا ۴ روز کاری، حدود '.Toman::format(900_000), 'مبلغ دقیق بر اساس شهر و وزن سفارش، در مرحلهٔ پرداخت مشخص می‌شود.'])
        ->assertSee('فقط '.Toman::format(50_000_000 - 1_000_000).' خرید بیشتر تا ارسال رایگان');

    Http::assertNothingSent();
});

it('shows the customer their address\'s city with its approximate price, counting the cart with this product toward free shipping', function (): void {
    app(SaveStoreSettings::class)([StoreSettings::SHIPPING_ESTIMATE_TEHRAN_KARAJ => 600_000, StoreSettings::SHIPPING_ESTIMATE_OTHER_CITIES => 900_000]);
    $this->actingAs($this->customer, 'customer');
    $inCart = deliverySku(1_000_000);
    expect(app(AddToCart::class)(new CartOwnerData($this->customer->getId(), null), $inCart->getId(), 1))->toBe(1);
    Address::factory()->for($this->customer)->inCity($this->shiraz->getProvinceId(), $this->shiraz->getId())->default()->create();

    livewire(ProductDelivery::class, ['variantId' => deliverySku(2_000_000)->getId()])
        ->assertSeeText(['ارسال به شیراز: ۲ تا ۴ روز کاری', 'هزینه ارسال: حدود '.Toman::format(900_000)])
        ->assertDontSee(Toman::format(600_000))
        ->assertSee('فقط '.Toman::format(50_000_000 - 3_000_000).' خرید بیشتر تا ارسال رایگان');
});

it('says shipping is free when the cart with this product passes the threshold', function (): void {
    app(SaveStoreSettings::class)([StoreSettings::SHIPPING_ESTIMATE_TEHRAN_KARAJ => 600_000]);
    $this->actingAs($this->customer, 'customer');
    Address::factory()->for($this->customer)->inCity(8, DeliveryTime::TEHRAN_CITY_ID)->default()->create();

    livewire(ProductDelivery::class, ['variantId' => deliverySku(60_000_000)->getId()])
        ->assertSeeText(['ارسال به تهران: ۱ تا ۳ روز کاری', 'هزینه ارسال: رایگان'])
        ->assertDontSee(['حدود', 'تا ارسال رایگان']);
});

it('lets a guest pick a delivery city, kept for the next product, and ignores a city without delivery', function (): void {
    app(SaveStoreSettings::class)([StoreSettings::SHIPPING_ESTIMATE_TEHRAN_KARAJ => 600_000, StoreSettings::SHIPPING_ESTIMATE_OTHER_CITIES => 900_000]);
    $variant = deliverySku(1_000_000);
    $closed = City::factory()->for($this->province)->create([City::COLUMN_NAME_FA => 'دماوند', City::COLUMN_IS_DELIVERY_ENABLED => false]);

    livewire(ProductDelivery::class, ['variantId' => $variant->getId()])
        ->call('startPicking')
        ->set('pickProvinceId', 8)
        ->assertSee('تهران')
        ->set('pickCityId', $closed->getId())
        ->assertSet('cityId', null)
        ->set('pickCityId', DeliveryTime::TEHRAN_CITY_ID)
        ->assertSet('cityId', DeliveryTime::TEHRAN_CITY_ID)
        ->assertSeeText(['ارسال به تهران: ۱ تا ۳ روز کاری', 'هزینه ارسال: حدود '.Toman::format(600_000), 'تغییر شهر']);

    expect(session(ProductDelivery::CITY_SESSION_KEY))->toBe(DeliveryTime::TEHRAN_CITY_ID);

    livewire(ProductDelivery::class, ['variantId' => deliverySku(500_000)->getId()])->assertSet('cityId', DeliveryTime::TEHRAN_CITY_ID);
});
