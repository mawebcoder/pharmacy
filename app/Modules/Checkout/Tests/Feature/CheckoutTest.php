<?php

declare(strict_types=1);

use App\Modules\Cart\Actions\AddToCart;
use App\Modules\Cart\Actions\SettleOrderCoupon;
use App\Modules\Cart\Data\CartOwnerData;
use App\Modules\Cart\Enums\CouponUsageStatus;
use App\Modules\Cart\Livewire\CartPage;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Models\Coupon;
use App\Modules\Cart\Models\CouponUsage;
use App\Modules\Catalog\Actions\SyncFlashDealPrices;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\FlashDeal;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Checkout\Actions\PlaceOrder;
use App\Modules\Checkout\Data\PlacedOrderData;
use App\Modules\Checkout\Data\PlaceOrderData;
use App\Modules\Checkout\Exceptions\CheckoutRefused;
use App\Modules\Checkout\Livewire\AddressStep;
use App\Modules\Checkout\Livewire\CheckoutPage;
use App\Modules\Checkout\Livewire\PaymentResult;
use App\Modules\Identity\Models\Address;
use App\Modules\Identity\Models\Customer;
use App\Modules\Locations\Models\City;
use App\Modules\Locations\Models\Province;
use App\Modules\Orders\Actions\ChangeOrderStatus;
use App\Modules\Orders\Enums\OrderActor;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Jobs\ExpirePendingOrders;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusLog;
use App\Modules\Orders\Queries\OrderInvoice;
use App\Modules\Payments\Actions\HandlePaymentCallback;
use App\Modules\Payments\Actions\OpenPaymentLink;
use App\Modules\Payments\Data\PaymentRequestData;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Exceptions\GatewayUnavailable;
use App\Modules\Payments\Models\Payment;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Pricing\Models\VariantPrice;
use App\Modules\Profile\Livewire\OrderDetail;
use App\Modules\Profile\Livewire\OrderList;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shipping\Actions\RecordShippingBoxPurchase;
use App\Modules\Shipping\Database\Seeders\TipaxCartonsSeeder;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Models\VariantBoxCapacity;
use App\Modules\Shipping\Support\DeliveryTime;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->province = Province::factory()->create([Province::COLUMN_ID => 8, Province::COLUMN_NAME_FA => 'تهران']);
    $this->city = City::factory()->for($this->province)->deliveryEnabled()->create([City::COLUMN_ID => 1, City::COLUMN_NAME_FA => 'تهران']);
    $this->customer = Customer::factory()->named()->create([Customer::COLUMN_MOBILE => '09123456789']);
    app(SaveStoreSettings::class)([StoreSettings::SHIPPING_FLAT_RATE => 500_000, StoreSettings::FREE_SHIPPING_THRESHOLD => 50_000_000]);
});

/**
 * An in-stock SKU at a price (rial) with its price record.
 */
function checkoutSku(int $price, string $name = 'کرم اوره'): ProductVariant
{
    $variant = ProductVariant::factory()
        ->for(Product::factory()->active()->create([Product::COLUMN_NAME_FA => $name]))
        ->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_PRICE => $price, ProductVariant::COLUMN_STOCK_STATUS => StockStatus::Available]);

    VariantPrice::factory()->create([
        VariantPrice::COLUMN_VARIANT_ID => $variant->getId(),
        VariantPrice::COLUMN_PRICE => $price,
        VariantPrice::COLUMN_REASON => PriceChangeReason::Initial,
    ]);

    return $variant;
}

/**
 * @param  array<int, int>  $quantities  variant id => quantity
 */
function fillCart(Customer $customer, array $quantities): void
{
    foreach ($quantities as $variantId => $quantity) {
        expect(app(AddToCart::class)(new CartOwnerData($customer->getId(), null), $variantId, $quantity))->toBe($quantity);
    }
}

function homeAddress(Customer $customer, bool $default = true): Address
{
    $factory = Address::factory()->for($customer)->inCity(8, 1);

    return ($default ? $factory->default() : $factory)->create([Address::COLUMN_TITLE => $default ? 'خانه' : 'محل کار', Address::COLUMN_PLAQUE => '12', Address::COLUMN_POSTAL_CODE => '1234567890']);
}

function placeOrder(Customer $customer, int $shownTotal, ?string $coupon = null): PlacedOrderData
{
    return app(PlaceOrder::class)(new PlaceOrderData($customer->getId(), $coupon, $shownTotal));
}

describe('the address step', function (): void {
    it('sends an empty cart back to the cart', function (): void {
        $this->actingAs($this->customer, 'customer');

        livewire(AddressStep::class)->assertRedirect(route('cart'));
    });

    it('keeps the picked address on the cart and goes on to checkout, ignoring others\' addresses', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $work = homeAddress($this->customer, default: false);
        $theirs = homeAddress(Customer::factory()->create());

        livewire(AddressStep::class)->call('picked', $theirs->getId());
        expect(Cart::query()->sole()->getAddressId())->toBeNull();

        livewire(AddressStep::class)
            ->call('picked', $work->getId())
            ->assertRedirect(route('checkout'));
        expect(Cart::query()->sole()->getAddressId())->toBe($work->getId());
    });
});

describe('the checkout page', function (): void {
    it('asks for an address first when the customer has none', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);

        livewire(CheckoutPage::class)->assertRedirect(route('checkout.address'));
        livewire(AddressStep::class)
            ->assertSeeHtml('wire:click="proceed" disabled')
            ->call('proceed')
            ->assertHasErrors('address')
            ->assertNoRedirect();
    });

    it('uses the picked address, else the default when none was picked or the picked one is gone', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $work = homeAddress($this->customer, default: false);

        livewire(CheckoutPage::class)->assertSee('خانه')->assertDontSee('محل کار');

        Cart::query()->sole()->setAddressId($work->getId())->save();
        livewire(CheckoutPage::class)->assertSee('محل کار');

        $work->delete();
        livewire(CheckoutPage::class)->assertSee('خانه');
    });

    it('charges the flat shipping rate, free over the threshold', function (): void {
        $this->actingAs($this->customer, 'customer');
        $variant = checkoutSku(1_000_000);
        fillCart($this->customer, [$variant->getId() => 1]);
        homeAddress($this->customer);

        livewire(CheckoutPage::class)->assertSet('shownTotal', 1_500_000);

        app(SaveStoreSettings::class)([StoreSettings::FREE_SHIPPING_THRESHOLD => 1_000_000]);
        livewire(CheckoutPage::class)->assertSet('shownTotal', 1_000_000)->assertSee('رایگان');
    });

    it('tells Tehran and Karaj two to three working days for delivery and other cities three to four', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        $address = homeAddress($this->customer);

        livewire(CheckoutPage::class)->assertSee('زمان تحویل: ۳ تا ۴ روز کاری');

        foreach ([DeliveryTime::TEHRAN_CITY_ID => 'تهران', DeliveryTime::KARAJ_CITY_ID => 'کرج'] as $cityId => $name) {
            City::factory()->for($this->province)->deliveryEnabled()->create([City::COLUMN_ID => $cityId, City::COLUMN_NAME_FA => $name]);
            $address->setCityId($cityId)->save();

            livewire(CheckoutPage::class)->assertSee('زمان تحویل: ۲ تا ۳ روز کاری')->assertDontSee('۳ تا ۴ روز کاری');
        }
    });

    it('names the items that can no longer be bought and holds the payment button', function (): void {
        $this->actingAs($this->customer, 'customer');
        $variant = checkoutSku(1_000_000, 'شربت تمام‌شده');
        fillCart($this->customer, [$variant->getId() => 1]);
        homeAddress($this->customer);
        $variant->setStockStatus(StockStatus::OutOfStock)->save();

        livewire(CheckoutPage::class)
            ->assertSee(['این کالاها دیگر قابل خرید نیستند:', 'شربت تمام‌شده', 'ابتدا سبد خرید را اصلاح کنید'])
            ->assertSeeHtml('data-test="checkout-cart-link"');
    });

    it('brings the refusal on top into view and links back to the cart when an item sold out after the page opened', function (): void {
        $this->actingAs($this->customer, 'customer');
        $variant = checkoutSku(1_000_000, 'شربت تمام‌شده');
        fillCart($this->customer, [$variant->getId() => 1]);
        homeAddress($this->customer);
        $page = livewire(CheckoutPage::class)->assertDontSeeHtml('data-test="checkout-cart-link"');
        $variant->setStockStatus(StockStatus::OutOfStock)->save();

        $page->call('pay')
            ->assertReturned(false)
            ->assertSet('noticeNeedsCart', true)
            ->assertDispatched('reveal-alert')
            ->assertSeeHtml(['data-test="checkout-notice"', 'data-test="checkout-cart-link"']);
    });

    it('brings a changed total into view without sending the customer back to the cart', function (): void {
        $this->actingAs($this->customer, 'customer');
        $variant = checkoutSku(1_000_000);
        fillCart($this->customer, [$variant->getId() => 1]);
        homeAddress($this->customer);
        $page = livewire(CheckoutPage::class);
        $variant->setPrice(1_200_000)->save();

        $page->call('pay')
            ->assertReturned(false)
            ->assertSet('noticeNeedsCart', false)
            ->assertDispatched('reveal-alert')
            ->assertSeeHtml('data-test="checkout-notice"')
            ->assertDontSeeHtml('data-test="checkout-cart-link"');
        expect(Order::query()->count())->toBe(0);
    });

    it('only logs an applied coupon and works the discount out on the fly', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(2_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $coupon = Coupon::factory()->percent(10)->create([Coupon::COLUMN_CODE => 'TEN']);

        livewire(CheckoutPage::class)
            ->set('couponInput', 'ten')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSet('shownTotal', 2_000_000 - 200_000 + 500_000);

        expect(CouponUsage::query()->sole()->getStatus())->toBe(CouponUsageStatus::Checkout)
            ->and(CouponUsage::query()->sole()->getCouponId())->toBe($coupon->getId())
            ->and(Order::query()->count())->toBe(0);
    });

    it('offers only coupons assigned to the customer that are valid, within both usage limits, a tap only filling the field', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(2_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $assign = function (Coupon $coupon, Customer ...$customers): void {
            foreach ($customers as $customer) {
                DB::table(Coupon::CUSTOMERS_TABLE)->insert(['coupon_id' => $coupon->getId(), 'customer_id' => $customer->getId()]);
            }
        };
        $assign(Coupon::factory()->percent(10, maxDiscount: 1_500_000)->create([Coupon::COLUMN_CODE => 'MINE-TEN', Coupon::COLUMN_MIN_ORDER_AMOUNT => 1_000_000]), $this->customer, Customer::factory()->create());
        Coupon::factory()->percent(20)->create([Coupon::COLUMN_CODE => 'OPEN-TWENTY']);
        $assign(Coupon::factory()->inactive()->create([Coupon::COLUMN_CODE => 'MINE-OFF']), $this->customer);
        $assign(Coupon::factory()->create([Coupon::COLUMN_CODE => 'MINE-OLD', Coupon::COLUMN_ENDS_AT => now()->subDay()]), $this->customer);
        $use = function (Coupon $coupon, Customer $customer): void {
            (new CouponUsage)->forceFill([
                CouponUsage::COLUMN_COUPON_ID => $coupon->getId(),
                CouponUsage::COLUMN_CUSTOMER_ID => $customer->getId(),
                CouponUsage::COLUMN_DISCOUNT_AMOUNT => 0,
                CouponUsage::COLUMN_STATUS => CouponUsageStatus::Used,
                CouponUsage::COLUMN_USED_AT => now(),
            ])->save();
        };
        $assign($usedUp = Coupon::factory()->create([Coupon::COLUMN_CODE => 'MINE-USED', Coupon::COLUMN_USAGE_LIMIT_PER_CUSTOMER => 1]), $this->customer);
        $use($usedUp, $this->customer);
        $assign($twice = Coupon::factory()->create([Coupon::COLUMN_CODE => 'MINE-TWICE', Coupon::COLUMN_USAGE_LIMIT_PER_CUSTOMER => 2]), $this->customer);
        $use($twice, $this->customer);
        $assign($full = Coupon::factory()->create([Coupon::COLUMN_CODE => 'MINE-FULL', Coupon::COLUMN_USAGE_LIMIT_TOTAL => 1, Coupon::COLUMN_USAGE_LIMIT_PER_CUSTOMER => 5]), $this->customer);
        $use($full, Customer::factory()->create());

        livewire(CheckoutPage::class)
            ->assertSee(['کدهای تخفیف شما', 'MINE-TEN', '۱۰٪ تخفیف', 'حداقل خرید: ۱۰۰٬۰۰۰ تومان', 'حداکثر تخفیف: ۱۵۰٬۰۰۰ تومان', 'MINE-TWICE'])
            ->assertDontSee(['OPEN-TWENTY', 'MINE-OFF', 'MINE-OLD', 'MINE-USED', 'MINE-FULL'])
            ->assertSeeHtml('$wire.couponInput = \'MINE-TEN\'')
            ->assertSet('shownTotal', 2_000_000 + 500_000);
        expect(CouponUsage::query()->where(CouponUsage::COLUMN_STATUS, CouponUsageStatus::Checkout)->count())->toBe(0);

        $other = Customer::factory()->create();
        $this->actingAs($other, 'customer');
        fillCart($other, [checkoutSku(2_000_000, 'شامپو')->getId() => 1]);
        homeAddress($other);
        livewire(CheckoutPage::class)->assertDontSee(['کدهای تخفیف شما', 'MINE-TEN']);
    });

    it('sends the customer to the gateway without a terms checkbox', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);

        $page = livewire(CheckoutPage::class);

        // The only checkbox is «فاکتور رسمی می‌خواهم» (owner, 2026-12-19).
        expect(substr_count($page->html(), 'type="checkbox"'))->toBe(1);
        // It returns true, so the «پرداخت» button stays disabled until the gateway opens (payButton).
        $page->call('pay')
            ->assertHasNoErrors()
            ->assertReturned(true)
            ->assertRedirect(Payment::query()->first()?->getUrl() ?? 'missing');
        expect(Order::query()->count())->toBe(1);
    });
});

describe('the invoice', function (): void {
    beforeEach(function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
    });

    it('tells the customer the invoice is digital and keeps orders without an official one by default', function (): void {
        livewire(CheckoutPage::class)
            ->assertSee(['فاکتور شما دیجیتال است.', 'حساب کاربری › سفارش‌ها', 'فاکتور رسمی می‌خواهم'])
            ->assertDontSee('شناسه ملی')
            ->call('pay')
            ->assertHasNoErrors();

        expect(Order::query()->sole()->getOfficialInvoice())->toBeNull();
    });

    it('keeps who the official invoice is for, with Latin digits, and prints the invoice in their name', function (): void {
        livewire(CheckoutPage::class)
            ->set('wantsOfficialInvoice', true)
            ->assertSee(['نام شرکت یا سازمان', 'شناسه ملی'])
            ->set('officialInvoice.legal_name', 'داروخانه دکتر رضایی')
            ->set('officialInvoice.national_id', '۱۰۱۰۰۵۷۲۹۸۳')
            ->set('officialInvoice.economic_code', '411111111111')
            ->call('pay')
            ->assertHasNoErrors();

        $order = Order::query()->sole();
        expect($order->getOfficialInvoice()?->toArray())->toBe([
            'legal_name' => 'داروخانه دکتر رضایی',
            'national_id' => '10100572983',
            'economic_code' => '411111111111',
            'phone' => null,
        ])
            ->and(app(OrderInvoice::class)->html($order))->toContain('فاکتور رسمی فروش کالا', 'داروخانه دکتر رضایی', '۱۰۱۰۰۵۷۲۹۸۳');
    });

    it('asks for a valid national id before placing an order with an official invoice', function (): void {
        livewire(CheckoutPage::class)
            ->set('wantsOfficialInvoice', true)
            ->set('officialInvoice.legal_name', 'شرکت نمونه')
            ->set('officialInvoice.national_id', '12345')
            ->call('pay')
            ->assertHasErrors(['officialInvoice.national_id'])
            ->assertSee('شناسه ملی ۱۱ رقم است.');

        expect(Order::query()->count())->toBe(0);
    });
});

describe('shipping through Tipax', function (): void {
    beforeEach(function (): void {
        config([
            'shipping.tipax.base_url' => 'https://tipax.test',
            'shipping.tipax.username' => 'shop',
            'shipping.tipax.password' => 'test-password',
            'shipping.tipax.api_key' => 'test-api-key',
        ]);
        $this->seed(TipaxCartonsSeeder::class);
        app(SaveStoreSettings::class)([StoreSettings::SHIPPING_ORIGIN_CITY_ID => 1]);
        $this->tipaxDown = false;
        // Two services on the route, priced one per request: same day 300,000 and express 700,000 rial.
        Http::fake(fn (Request $request) => match (true) {
            $this->tipaxDown => Http::response(null, 500),
            str_ends_with($request->url(), 'Account/token') => Http::response(['accessToken' => 'token-123', 'expiresIn' => 3600]),
            str_ends_with($request->url(), 'GetServicesBetweenCities') => Http::response(['isSuccess' => true, 'data' => ['serviceList' => [
                ['serviceId' => 1, 'serviceKind' => 'اکسپرس ', 'deliveryDay' => 4320],
                ['serviceId' => 12, 'serviceKind' => 'همان روز', 'deliveryDay' => 600],
            ]]]),
            default => Http::response([[
                'regularRate' => ['serviceId' => $request['packageInputs'][0]['serviceId'], 'finalPrice' => $request['packageInputs'][0]['serviceId'] === 12 ? 300_000 : 700_000],
            ]]),
        });
        $this->variant = checkoutSku(1_000_000);
        $this->variant->setWeightG(300)->save();
        (new VariantBoxCapacity)
            ->setVariantId($this->variant->getId())
            ->setBoxId(ShippingBox::query()->where(ShippingBox::COLUMN_TIPAX_SIZE, 3)->sole()->getId())
            ->setCapacity(6)
            ->save();
        fillCart($this->customer, [$this->variant->getId() => 2]);
        homeAddress($this->customer);
    });

    it('shows one shipping price, the cheapest Tipax service', function (): void {
        $this->actingAs($this->customer, 'customer');

        livewire(CheckoutPage::class)
            ->assertSet('shownTotal', 2_300_000)
            ->assertDontSee('تخمینی')
            ->assertDontSee('تیپاکس اکسپرس');
    });

    it('shows the boxes and what each holds outside production, but never in production', function (): void {
        $this->actingAs($this->customer, 'customer');

        livewire(CheckoutPage::class)
            ->assertSeeHtml('data-test="shipping-packing"')
            ->assertSee('۱ بسته')
            ->assertSee('کارتن سایز 3')
            ->assertSee('کرم اوره × ۲');

        $this->app['env'] = 'production';

        livewire(CheckoutPage::class)
            ->assertSet('shownTotal', 2_300_000)
            ->assertDontSeeHtml('data-test="shipping-packing"')
            ->assertDontSee('کارتن سایز 3');
    });

    it('records the estimate and its Tipax service on the order', function (): void {
        $placed = app(PlaceOrder::class)(new PlaceOrderData($this->customer->getId(), null, 2_300_000));
        $order = Order::query()->findOrFail($placed->orderId);

        expect($order)
            ->getShippingMethod()->toBe('tipax')
            ->getShippingPrice()->toBe(300_000)
            ->getShippingTotal()->toBe(300_000)
            ->and($order->getShippingQuoteSnapshot())->toMatchArray(['option' => 'tipax.12', 'label' => 'تیپاکس همان روز', 'delivery_days' => 1]);
    });

    it('shows the customer what the shipping is made of and keeps it on the order', function (): void {
        app(SaveStoreSettings::class)([StoreSettings::SHIPPING_HANDLING_FEE => 100_000]);
        $_ = app(RecordShippingBoxPurchase::class)(ShippingBox::query()->where(ShippingBox::COLUMN_TIPAX_SIZE, 3)->sole()->getId(), 50, 120_000, now());
        $this->actingAs($this->customer, 'customer');

        // Tipax 300,000; packing 100,000 + 60% of the box's 120,000 = 172,000 → 180,000.
        livewire(CheckoutPage::class)
            ->assertSet('shownTotal', 2_480_000)
            ->assertSeeHtml('data-test="shipping-breakdown"')
            ->assertSeeInOrder(['کرایه تیپاکس', '۳۰٬۰۰۰ تومان', 'بسته‌بندی', '۱۸٬۰۰۰ تومان']);

        $order = Order::query()->findOrFail(app(PlaceOrder::class)(new PlaceOrderData($this->customer->getId(), null, 2_480_000))->orderId);

        expect($order->getShippingTotal())->toBe(480_000)
            ->and($order->shippingBreakdown()?->lines())->toBe([
                ['label' => 'کرایه تیپاکس', 'amount' => 300_000],
                ['label' => 'بسته‌بندی', 'amount' => 180_000],
            ]);
        livewire(OrderDetail::class, ['order' => $order->getId()])
            ->assertSeeInOrder(['کرایه تیپاکس', '۳۰٬۰۰۰ تومان', 'بسته‌بندی', '۱۸٬۰۰۰ تومان']);
    });

    it('shows no breakdown when shipping is free', function (): void {
        app(SaveStoreSettings::class)([StoreSettings::FREE_SHIPPING_THRESHOLD => 1_000_000, StoreSettings::SHIPPING_HANDLING_FEE => 100_000]);
        $this->actingAs($this->customer, 'customer');

        livewire(CheckoutPage::class)->assertDontSeeHtml('data-test="shipping-breakdown"');
    });

    it('takes the whole estimate off when shipping is free', function (): void {
        app(SaveStoreSettings::class)([StoreSettings::FREE_SHIPPING_THRESHOLD => 1_000_000]);

        $placed = app(PlaceOrder::class)(new PlaceOrderData($this->customer->getId(), null, 2_000_000));

        expect(Order::query()->findOrFail($placed->orderId))
            ->getShippingPrice()->toBe(300_000)
            ->getShippingDiscount()->toBe(300_000)
            ->getShippingDiscountReason()->toBe('threshold')
            ->getShippingTotal()->toBe(0);
    });

    it('charges the flat rate when Tipax does not answer', function (): void {
        $this->tipaxDown = true;
        $this->actingAs($this->customer, 'customer');

        livewire(CheckoutPage::class)->assertSet('shownTotal', 2_500_000);
        expect(app(PlaceOrder::class)(new PlaceOrderData($this->customer->getId(), null, 2_500_000)))
            ->and(Order::query()->sole()->getShippingMethod())->toBe('flat');
    });
});

describe('placing the order', function (): void {
    it('creates a pending order with copies of the address, customer, items, supplier and coupon', function (): void {
        // The expiry is compared to the second; a clock tick between placing and checking made this flaky.
        $this->freezeSecond();
        $cream = checkoutSku(1_000_000, 'کرم اوره');
        $serum = checkoutSku(3_000_005, 'سرم ویتامین C');
        fillCart($this->customer, [$cream->getId() => 2, $serum->getId() => 1]);
        $address = homeAddress($this->customer);
        Coupon::factory()->percent(10)->create([Coupon::COLUMN_CODE => 'TEN']);

        $placed = placeOrder($this->customer, 2_000_000 + 3_000_005 - 500_000 + 500_000, 'TEN');

        $order = Order::query()->with('items')->findOrFail($placed->orderId);
        $item = $order->items->first(fn (OrderItem $item): bool => $item->getVariantId() === $cream->getId());
        expect($order->getStatus())->toBe(OrderStatus::Pending)
            ->and($order->getPaymentStatus())->toBe(PaymentStatus::Pending)
            ->and($order->getNumber())->toMatch('/^HUT-\d{6}-\d{6}$/')
            ->and($order->getSubtotal())->toBe(5_000_005)
            ->and($order->getDiscountTotal())->toBe(500_000)
            ->and($order->getShippingTotal())->toBe(500_000)
            ->and($order->getTotal())->toBe(5_000_005)
            ->and($order->getExpiresAt()?->timestamp)->toBe(now()->addMinutes(15)->timestamp)
            ->and($order->getAddressSnapshot())->toMatchArray(['address_id' => $address->getId(), 'province' => 'تهران', 'city' => 'تهران', 'main_street' => 'ولیعصر', 'plaque' => '12', 'postal_code' => '1234567890'])
            ->and($order->getCustomerSnapshot())->toBe(['name' => 'سارا رضایی', 'mobile' => '09123456789'])
            ->and($order->getCouponCode())->toBe('TEN')
            ->and($order->getCouponSnapshot())->toMatchArray(['type' => 'percent', 'value' => 10])
            ->and($item->getProductName())->toBe('کرم اوره')
            ->and($item->getQuantity())->toBe(2)
            ->and($item->getUnitPrice())->toBe(1_000_000)
            // The supplier and what we paid come from the purchase document, not checkout (owner, 2026-12-17).
            ->and($item->getProviderId())->toBeNull()
            ->and($item->getUnitCost())->toBeNull()
            ->and($item->getVariantPriceId())->not->toBeNull()
            ->and($item->getProductSnapshot()['product']['name_fa'] ?? null)->toBe('کرم اوره')
            ->and($item->getProductSnapshot()['sku']['sku'] ?? null)->toBe($cream->getSku());
    });

    it('shares the coupon discount over the items so their discounts add up to the order\'s', function (): void {
        $variants = [checkoutSku(1_000_003), checkoutSku(2_000_007), checkoutSku(3_333_333)];
        fillCart($this->customer, [$variants[0]->getId() => 1, $variants[1]->getId() => 3, $variants[2]->getId() => 1]);
        homeAddress($this->customer);
        Coupon::factory()->percent(7)->create([Coupon::COLUMN_CODE => 'SEVEN']);
        $subtotal = 1_000_003 + 3 * 2_000_007 + 3_333_333;
        $discount = intdiv(intdiv($subtotal * 7, 100), 10) * 10;

        $order = Order::query()->with('items')->findOrFail(placeOrder($this->customer, $subtotal - $discount + 500_000, 'SEVEN')->orderId);

        expect($order->getDiscountTotal())->toBe($discount)
            ->and($order->items->sum(fn (OrderItem $item): int => $item->getCouponDiscountTotal()))->toBe($discount)
            ->and($order->items->every(fn (OrderItem $item): bool => $item->getPaidTotal() === $item->getUnitPrice() * $item->getQuantity() - $item->getCouponDiscountTotal()))->toBeTrue();
    });

    it('keeps each item\'s haraj, coupon and paid amounts per unit and in total, adding up to the order\'s', function (): void {
        $onHaraj = checkoutSku(1_000_000);
        VariantPrice::query()->where(VariantPrice::COLUMN_VARIANT_ID, $onHaraj->getId())->update([VariantPrice::COLUMN_PRICE => 1_250_000, VariantPrice::COLUMN_SALE_PRICE => 1_000_000]);
        $variants = [$onHaraj, checkoutSku(2_000_007), checkoutSku(3_333_333)];
        fillCart($this->customer, [$variants[0]->getId() => 3, $variants[1]->getId() => 7, $variants[2]->getId() => 1]);
        homeAddress($this->customer);
        Coupon::factory()->percent(7)->create([Coupon::COLUMN_CODE => 'SEVEN']);
        $subtotal = 3 * 1_000_000 + 7 * 2_000_007 + 3_333_333;
        $discount = intdiv(intdiv($subtotal * 7, 100), 10) * 10;

        $order = Order::query()->with('items')->findOrFail(placeOrder($this->customer, $subtotal - $discount + 500_000, 'SEVEN')->orderId);
        $haraj = $order->items->first(fn (OrderItem $item): bool => $item->getVariantId() === $onHaraj->getId());

        expect($order->items->sum(fn (OrderItem $item): int => $item->getUnitPrice() * $item->getQuantity()))->toBe($order->getSubtotal())
            ->and($order->items->sum(fn (OrderItem $item): int => $item->getCouponDiscountTotal()))->toBe($order->getDiscountTotal())
            ->and($order->items->sum(fn (OrderItem $item): int => $item->getPaidTotal()))->toBe($order->getSubtotal() - $order->getDiscountTotal())
            ->and($order->items->sum(fn (OrderItem $item): int => $item->getPaidTotal()) + $order->getShippingTotal())->toBe($order->getTotal())
            ->and($haraj->getHarajDiscountUnit())->toBe(250_000)
            ->and($haraj->getHarajDiscountTotal())->toBe(750_000);

        foreach ($order->items as $item) {
            $quantity = $item->getQuantity();

            expect($item->getHarajDiscountTotal())->toBe($item->getHarajDiscountUnit() * $quantity)
                ->and($item->getListPrice() - $item->getHarajDiscountUnit())->toBe($item->getUnitPrice())
                ->and($item->getPaidUnit())->toBe(intdiv($item->getPaidTotal(), $quantity))
                ->and($item->getCouponDiscountUnit())->toBe($item->getUnitPrice() - $item->getPaidUnit())
                ->and($item->getPaidTotal())->toBe($item->getUnitPrice() * $quantity - $item->getCouponDiscountTotal())
                // Paid rounded down per unit: returns never refund more; the last ones take the remainder (under quantity rial).
                ->and($item->getPaidTotal() - $item->getPaidUnit() * $quantity)->toBeGreaterThanOrEqual(0)->toBeLessThan($quantity);
        }
    });

    it('records the shipping price, its discount and why on every order', function (int $price, ?string $code, int $charged, int $discount, ?string $reason): void {
        fillCart($this->customer, [checkoutSku($price)->getId() => 1]);
        homeAddress($this->customer);
        Coupon::factory()->freeShipping()->create([Coupon::COLUMN_CODE => 'SHIP']);

        $order = Order::query()->findOrFail(placeOrder($this->customer, $price + $charged, $code)->orderId);

        expect($order)
            ->getShippingPrice()->toBe(500_000)
            ->getShippingDiscount()->toBe($discount)
            ->getShippingDiscountReason()->toBe($reason)
            ->getShippingTotal()->toBe($charged)
            ->and($order->getShippingPrice() - $order->getShippingDiscount())->toBe($order->getShippingTotal());
    })->with([
        'paid shipping' => [1_000_000, null, 500_000, 0, null],
        'free-shipping coupon' => [1_000_000, 'SHIP', 0, 500_000, 'coupon'],
        'free-shipping threshold' => [50_000_000, null, 0, 500_000, 'threshold'],
    ]);

    it('reserves the coupon, empties the cart, logs the status and opens one payment link', function (): void {
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        Coupon::factory()->freeShipping()->create([Coupon::COLUMN_CODE => 'SHIP']);

        $placed = placeOrder($this->customer, 1_000_000, 'SHIP');

        expect(CouponUsage::query()->sole())->getStatus()->toBe(CouponUsageStatus::Reserved)->getOrderId()->toBe($placed->orderId)
            ->and(CartItem::query()->count())->toBe(0)
            ->and(OrderStatusLog::query()->sole())->getToStatus()->toBe(OrderStatus::Pending)->getActorType()->toBe(OrderActor::Customer)
            ->and(Payment::query()->sole())->getStatus()->toBe(PaymentAttemptStatus::Pending)->getAmount()->toBe(1_000_000)
            ->and($placed->paymentUrl)->toBe(Payment::query()->sole()->getUrl());
    });

    it('creates nothing and says why when something changed since the page was shown', function (string $change, string $code): void {
        $variant = checkoutSku(1_000_000);
        fillCart($this->customer, [$variant->getId() => 1]);
        homeAddress($this->customer);
        $shown = 1_500_000;
        $coupon = null;

        match ($change) {
            'price' => $variant->setPrice(1_200_000)->save(),
            'stock' => $variant->setStockStatus(StockStatus::OutOfStock)->save(),
            'coupon' => $coupon = Coupon::factory()->inactive()->create([Coupon::COLUMN_CODE => 'OFF'])->getCode(),
            'city' => $this->city->setIsDeliveryEnabled(false)->save(),
            default => $shown = 999,
        };

        expect(fn (): PlacedOrderData => placeOrder($this->customer, $shown, $coupon))
            ->toThrow(fn (CheckoutRefused $refused): bool => $refused->errorCode() === $code);

        expect(Order::query()->count())->toBe(0)
            ->and(CartItem::query()->count())->toBe(1);
    })->with([
        'price changed' => ['price', 'checkout_total_changed'],
        'out of stock' => ['stock', 'checkout_items_unavailable'],
        'coupon no longer valid' => ['coupon', 'checkout_coupon_invalid'],
        'city delivery off' => ['city', 'checkout_address_not_deliverable'],
        'tampered total' => ['tampered', 'checkout_total_changed'],
    ]);

    it('keeps the order unchanged when the product, price, address or city change later', function (): void {
        $variant = checkoutSku(1_000_000, 'کرم اوره');
        fillCart($this->customer, [$variant->getId() => 1]);
        $address = homeAddress($this->customer);
        $order = Order::query()->with('items')->findOrFail(placeOrder($this->customer, 1_500_000)->orderId);
        $before = [$order->getAddressSnapshot(), $order->items->first()?->toArray()];

        $variant->product?->setNameFa('کرم جدید')->save();
        $variant->setPrice(9_000_000)->save();
        $address->setMainStreet('انقلاب')->setPostalCode('9999999999')->save();
        $this->city->setNameFa('شهر دیگر')->save();

        $after = Order::query()->with('items')->findOrFail($order->getId());
        expect([$after->getAddressSnapshot(), $after->items->first()?->toArray()])->toBe($before);
    });
});

describe('paying', function (): void {
    it('marks the order paid and the coupon used when the gateway confirms', function (): void {
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        Coupon::factory()->freeShipping()->create([Coupon::COLUMN_CODE => 'SHIP']);
        $placed = placeOrder($this->customer, 1_000_000, 'SHIP');
        $authority = Payment::query()->sole()->getAuthority();

        $this->get(route('payments.callback', ['Authority' => $authority, 'Status' => 'OK']))->assertRedirect(route('checkout.result', $placed->orderId));
        $this->get(route('payments.callback', ['Authority' => $authority, 'Status' => 'OK']))->assertRedirect();

        $order = Order::query()->findOrFail($placed->orderId);
        expect($order->getStatus())->toBe(OrderStatus::Paid)
            ->and($order->getPaymentStatus())->toBe(PaymentStatus::Paid)
            ->and($order->getPaidAt())->not->toBeNull()
            ->and(CouponUsage::query()->sole()->getStatus())->toBe(CouponUsageStatus::Used)
            ->and(OrderStatusLog::query()->where(OrderStatusLog::COLUMN_TO_STATUS, OrderStatus::Paid)->count())->toBe(1);
    });

    it('keeps one link per order: reused while open, a new one only after a failure', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $placed = placeOrder($this->customer, 1_500_000);
        $first = Payment::query()->sole();

        livewire(OrderList::class)->call('pay', $placed->orderId)->assertReturned(true)->assertRedirect($first->getUrl());
        expect(Payment::query()->count())->toBe(1);

        $this->get(route('payments.callback', ['Authority' => $first->getAuthority(), 'Status' => 'NOK']));
        expect($first->refresh()->getStatus())->toBe(PaymentAttemptStatus::Failed)
            ->and(Order::query()->findOrFail($placed->orderId)->getStatus())->toBe(OrderStatus::Pending);

        livewire(OrderList::class)->call('pay', $placed->orderId);
        expect(Payment::query()->count())->toBe(2)
            ->and(Payment::query()->open()->count())->toBe(1);
    });

    it('closes the order\'s open link when a link for another amount is opened, so only one can be paid', function (): void {
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $placed = placeOrder($this->customer, 1_500_000);
        $first = Payment::query()->sole();

        $url = app(OpenPaymentLink::class)(new PaymentRequestData($placed->orderId, 1_200_000, 'سفارش', '', now()->addMinutes(30)));

        $second = Payment::query()->whereKeyNot($first->getId())->sole();
        expect($url)->toBe($second->getUrl())
            ->and($first->refresh()->getStatus())->toBe(PaymentAttemptStatus::Failed)
            ->and($first->getFailureReason())->toBe(OpenPaymentLink::REPLACED)
            ->and(Payment::query()->open()->sole()->getId())->toBe($second->getId());

        $this->get(route('payments.callback', ['Authority' => $first->getAuthority(), 'Status' => 'OK']));
        expect($first->refresh()->getStatus())->toBe(PaymentAttemptStatus::Failed)
            ->and(Order::query()->findOrFail($placed->orderId)->getStatus())->toBe(OrderStatus::Pending);
    });

    it('locks the order before its payments in the callback and when opening a link, as order edits do', function (): void {
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $placed = placeOrder($this->customer, 1_500_000);
        $first = Payment::query()->sole();
        $locked = [];
        DB::listen(function ($query) use (&$locked): void {
            if (str_contains($query->sql, 'for update')) {
                $locked[] = preg_match('/from `(\w+)`/', $query->sql, $table) === 1 ? $table[1] : $query->sql;
            }
        });

        $_ = app(OpenPaymentLink::class)(new PaymentRequestData($placed->orderId, 1_200_000, 'سفارش', '', now()->addMinutes(30)));
        expect($locked)->toBe(['orders', 'payments']);

        $locked = [];
        $this->get(route('payments.callback', ['Authority' => Payment::query()->whereKeyNot($first->getId())->sole()->getAuthority(), 'Status' => 'OK']));
        expect(array_slice($locked, 0, 2))->toBe(['orders', 'payments'])
            ->and(Order::query()->findOrFail($placed->orderId)->getStatus())->toBe(OrderStatus::Paid);
    });

    it('opens no link while another click is opening one for the same order', function (): void {
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $placed = placeOrder($this->customer, 1_500_000);
        Payment::query()->sole()->setStatus(PaymentAttemptStatus::Failed)->save();
        Sleep::fake(syncWithCarbon: true);
        $held = Cache::lock('payment-link:'.$placed->orderId, 30);
        $held->get();

        expect(fn () => app(OpenPaymentLink::class)(new PaymentRequestData($placed->orderId, 1_500_000, 'سفارش', '', now()->addMinutes(30))))
            ->toThrow(GatewayUnavailable::class)
            ->and(Payment::query()->count())->toBe(1);

        $held->release();
    });

    it('refuses a second successful payment for an order that is already paid', function (): void {
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $placed = placeOrder($this->customer, 1_500_000);
        $first = Payment::query()->sole();
        // A second attempt still open, as from another tab.
        $second = $first->replicate([Payment::COLUMN_PAID_ORDER_ID])->setAuthority('SECOND-TAB')->setStatus(PaymentAttemptStatus::Pending);
        $second->save();

        $this->get(route('payments.callback', ['Authority' => $first->getAuthority(), 'Status' => 'OK']));
        $this->get(route('payments.callback', ['Authority' => 'SECOND-TAB', 'Status' => 'OK']));

        expect($second->refresh())
            ->getStatus()->toBe(PaymentAttemptStatus::Failed)
            ->getFailureReason()->toBe(HandlePaymentCallback::ALREADY_PAID)
            ->getRefId()->toBeNull()
            ->and(Payment::query()->where(Payment::COLUMN_STATUS, PaymentAttemptStatus::Paid)->count())->toBe(1)
            ->and(Order::query()->findOrFail($placed->orderId)->getStatus())->toBe(OrderStatus::Paid)
            ->and(OrderStatusLog::query()->where(OrderStatusLog::COLUMN_TO_STATUS, OrderStatus::Paid)->count())->toBe(1);
    });

    it('lets the database keep a single paid payment per order', function (): void {
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        placeOrder($this->customer, 1_500_000);
        $first = Payment::query()->sole();
        $first->setStatus(PaymentAttemptStatus::Paid)->save();

        expect(fn () => $first->replicate([Payment::COLUMN_PAID_ORDER_ID])->setAuthority('SECOND-TAB')->setStatus(PaymentAttemptStatus::Paid)->save())
            ->toThrow(UniqueConstraintViolationException::class);
    });

    it('counts flash deal units when the order is placed, never past the limit, and gives them back when it expires', function (): void {
        $variant = checkoutSku(1_000_000);
        $deal = FlashDeal::factory()->limitedTo(2)->create([FlashDeal::COLUMN_VARIANT_ID => $variant->getId(), FlashDeal::COLUMN_DEAL_PRICE => 800_000]);
        app(SyncFlashDealPrices::class)();
        fillCart($this->customer, [$variant->getId() => 2]);
        homeAddress($this->customer);

        $placed = placeOrder($this->customer, 2 * 800_000 + 500_000);

        expect($deal->fresh()->getSoldCount())->toBe(2)
            ->and(OrderItem::query()->sole()->getFlashDealId())->toBe($deal->getId())
            ->and(OrderItem::query()->sole()->getUnitPrice())->toBe(800_000)
            // Sold out: the SKU is back at its regular price.
            ->and($variant->fresh()->currentPrice())->toBe(1_000_000);

        $this->travel((int) config('payments.pending_expiry_minutes') + 1)->minutes();
        app(ExpirePendingOrders::class)->handle(app(ChangeOrderStatus::class), app(SettleOrderCoupon::class));

        expect(Order::query()->findOrFail($placed->orderId)->getStatus())->toBe(OrderStatus::Expired)
            ->and($deal->fresh()->getSoldCount())->toBe(0)
            ->and($variant->fresh()->currentPrice())->toBe(800_000);
    });

    it('locks the order\'s flash deals in id order, whatever the order of the cart', function (): void {
        $cream = checkoutSku(1_000_000, 'کرم اوره');
        $serum = checkoutSku(1_000_000, 'سرم ویتامین سی');
        $creamDeal = FlashDeal::factory()->create([FlashDeal::COLUMN_VARIANT_ID => $cream->getId(), FlashDeal::COLUMN_DEAL_PRICE => 800_000]);
        $serumDeal = FlashDeal::factory()->create([FlashDeal::COLUMN_VARIANT_ID => $serum->getId(), FlashDeal::COLUMN_DEAL_PRICE => 800_000]);
        app(SyncFlashDealPrices::class)();
        fillCart($this->customer, [$serum->getId() => 1, $cream->getId() => 1]);
        homeAddress($this->customer);
        $locked = [];
        DB::listen(function ($query) use (&$locked): void {
            if (str_contains($query->sql, 'from `flash_deals`') && str_contains($query->sql, 'for update')) {
                $locked[] = $query->bindings[0];
            }
        });

        placeOrder($this->customer, 2 * 800_000 + 500_000);

        expect($locked)->toBe([$creamDeal->getId(), $serumDeal->getId()]);
    });

    it('refuses the order when the deal sold out since the page was shown', function (): void {
        $variant = checkoutSku(1_000_000);
        $deal = FlashDeal::factory()->limitedTo(1)->create([FlashDeal::COLUMN_VARIANT_ID => $variant->getId(), FlashDeal::COLUMN_DEAL_PRICE => 800_000]);
        app(SyncFlashDealPrices::class)();
        fillCart($this->customer, [$variant->getId() => 1]);
        homeAddress($this->customer);
        // Someone else took the last unit a moment ago; the SKU still shows the deal price to this customer.
        $deal->setSoldCount(1)->save();

        expect(fn () => placeOrder($this->customer, 800_000 + 500_000))->toThrow(CheckoutRefused::class, 'پیشنهاد لحظه‌ای')
            ->and(Order::query()->count())->toBe(0)
            ->and($deal->fresh()->getSoldCount())->toBe(1);
    });

    it('expires an unpaid order, releases its coupon and refuses to pay it', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        Coupon::factory()->freeShipping()->create([Coupon::COLUMN_CODE => 'SHIP']);
        $placed = placeOrder($this->customer, 1_000_000, 'SHIP');

        $this->travel((int) config('payments.pending_expiry_minutes') + 1)->minutes();
        app(ExpirePendingOrders::class)->handle(app(ChangeOrderStatus::class), app(SettleOrderCoupon::class));

        $order = Order::query()->findOrFail($placed->orderId);
        expect($order->getStatus())->toBe(OrderStatus::Expired)
            ->and($order->getPaymentStatus())->toBe(PaymentStatus::Expired)
            ->and(CouponUsage::query()->sole()->getStatus())->toBe(CouponUsageStatus::Released);

        livewire(OrderList::class)->call('pay', $placed->orderId)->assertReturned(false)->assertNoRedirect();
        expect(Payment::query()->count())->toBe(1);
    });

    it('closes checkout before launch: the cart offers the waiting list and no order is created', function (): void {
        config(['payments.checkout_enabled' => false]);
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);

        livewire(CartPage::class)
            ->assertSee('فروش آنلاین هوتانا به‌زودی شروع می‌شود')
            ->assertDontSee('ادامه خرید')
            ->call('proceed')
            ->assertNoRedirect();
        livewire(AddressStep::class)->assertRedirect(route('cart'));
        livewire(CheckoutPage::class)->assertRedirect(route('cart'));

        expect(fn () => placeOrder($this->customer, 1_500_000))->toThrow(CheckoutRefused::class)
            ->and(Order::query()->count())->toBe(0);
    });

    it('reports an unavailable gateway and leaves the order payable from the result page', function (): void {
        Exceptions::fake();
        config(['payments.fake_enabled' => false]);
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);

        $placed = placeOrder($this->customer, 1_500_000);

        expect($placed->paymentUrl)->toBeNull()
            ->and(Order::query()->findOrFail($placed->orderId)->canBePaid())->toBeTrue()
            ->and(Payment::query()->count())->toBe(0);
        Exceptions::assertReported(GatewayUnavailable::class);
        livewire(PaymentResult::class, ['order' => $placed->orderId])
            ->assertSee('اتصال به درگاه پرداخت برقرار نشد')
            ->assertDontSee('پرداخت تکمیل نشد')
            ->assertSee('تلاش دوباره');
    });

    it('reports an unavailable gateway when the customer tries to pay again', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        config(['payments.fake_enabled' => false]);
        $placed = placeOrder($this->customer, 1_500_000);
        Exceptions::fake();

        livewire(PaymentResult::class, ['order' => $placed->orderId])->call('pay', $placed->orderId)->assertNoRedirect();

        Exceptions::assertReported(GatewayUnavailable::class);
    });

    it('says why the payment failed once the customer reached the gateway', function (): void {
        $this->actingAs($this->customer, 'customer');
        fillCart($this->customer, [checkoutSku(1_000_000)->getId() => 1]);
        homeAddress($this->customer);
        $placed = placeOrder($this->customer, 1_500_000);
        Payment::query()->sole()->setStatus(PaymentAttemptStatus::Failed)->setFailureReason('پرداخت لغو شد یا ناموفق بود.')->save();

        livewire(PaymentResult::class, ['order' => $placed->orderId])
            ->assertSee('پرداخت لغو شد یا ناموفق بود.')
            ->assertDontSee('اتصال به درگاه پرداخت برقرار نشد')
            ->assertSeeHtml('data-test="payment-countdown"')
            ->assertSee('تا پایان مهلت پرداخت');
    });
});

describe('the customer\'s orders', function (): void {
    it('shows only their orders, with «پرداخت» on pending ones and «جزئیات سفارش» on each, but no «لغو سفارش»', function (): void {
        $this->actingAs($this->customer, 'customer');
        Order::factory()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId(), Order::COLUMN_NUMBER => 'HUT-140508-000001']);
        Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId(), Order::COLUMN_NUMBER => 'HUT-140508-000002']);
        Order::factory()->create([Order::COLUMN_NUMBER => 'HUT-140508-000003']);

        livewire(OrderList::class)
            ->assertSee('HUT-140508-000001')
            ->assertSee('HUT-140508-000002')
            ->assertDontSee('HUT-140508-000003')
            ->assertSeeHtml('x-on:click="pay(')
            ->assertSee('جزئیات سفارش')
            ->assertDontSee('لغو سفارش');
    });

    it('lets the customer cancel a paid or processing order, marking the money to refund, but not one on its way', function (): void {
        $this->actingAs($this->customer, 'customer');
        $paid = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId()]);
        $processing = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId(), Order::COLUMN_STATUS => OrderStatus::Processing]);
        $onTheWay = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId(), Order::COLUMN_STATUS => OrderStatus::OnTheWay]);

        livewire(OrderDetail::class, ['order' => $paid->getId()])->call('cancel', $paid->getId());
        livewire(OrderDetail::class, ['order' => $processing->getId()])->call('cancel', $processing->getId());
        livewire(OrderDetail::class, ['order' => $onTheWay->getId()])->call('cancel', $onTheWay->getId());

        expect($paid->refresh()->getStatus())->toBe(OrderStatus::Cancelled)
            ->and($paid->getPaymentStatus())->toBe(PaymentStatus::RefundPending)
            ->and($processing->refresh()->getStatus())->toBe(OrderStatus::Cancelled)
            ->and($processing->getPaymentStatus())->toBe(PaymentStatus::RefundPending)
            ->and($onTheWay->refresh()->getStatus())->toBe(OrderStatus::OnTheWay);
    });

    it('offers «لغو سفارش» on the order page only until the order is on its way', function (OrderStatus $status, bool $offered): void {
        $this->actingAs($this->customer, 'customer');
        $order = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId(), Order::COLUMN_STATUS => $status]);

        $page = livewire(OrderDetail::class, ['order' => $order->getId()]);

        $offered ? $page->assertSee('لغو سفارش') : $page->assertDontSee('لغو سفارش');
    })->with([
        'paid' => [OrderStatus::Paid, true],
        'processing' => [OrderStatus::Processing, true],
        'on the way' => [OrderStatus::OnTheWay, false],
        'delivered' => [OrderStatus::Delivered, false],
    ]);

    it('puts the still-available items back into the cart at today\'s price and reports the rest', function (): void {
        $this->actingAs($this->customer, 'customer');
        $available = checkoutSku(1_000_000, 'کرم اوره');
        $gone = checkoutSku(2_000_000, 'سرم قدیمی');
        $order = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId()]);
        foreach ([[$available, 3], [$gone, 1]] as [$variant, $quantity]) {
            (new OrderItem)->setOrderId($order->getId())->setVariantId($variant->getId())->setProductName($variant->product?->getNameFa() ?? '')->setSku($variant->getSku())
                ->setQuantity($quantity)->setListPrice(500_000)->setUnitPrice(500_000)->setPaidTotal(500_000 * $quantity)->setProductSnapshot([])->save();
        }
        $gone->setStockStatus(StockStatus::OutOfStock)->save();

        livewire(OrderList::class)->call('reorder', $order->getId())->assertRedirect(route('cart'));

        expect(CartItem::query()->sole())->getVariantId()->toBe($available->getId())->getQuantity()->toBe(3)
            ->and(session('reorder.message'))->toContain('۱ کالا دیگر موجود نیست');
    });

    it('never shows another customer\'s payment result', function (): void {
        $this->actingAs($this->customer, 'customer');
        $theirs = Order::factory()->create();

        livewire(PaymentResult::class, ['order' => $theirs->getId()])->assertNotFound();
    });

    it('never pays, cancels or reorders another customer\'s order', function (string $action): void {
        $this->actingAs($this->customer, 'customer');
        $theirs = Order::factory()->paid()->create();

        livewire(OrderList::class)->call($action, $theirs->getId())->assertNotFound();

        expect($theirs->fresh()->getStatus())->toBe(OrderStatus::Paid)
            ->and(CartItem::query()->count())->toBe(0);
    })->with(['pay', 'reorder']);

    it('never cancels another customer\'s order from an order page', function (): void {
        $this->actingAs($this->customer, 'customer');
        $mine = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId()]);
        $theirs = Order::factory()->paid()->create();

        livewire(OrderDetail::class, ['order' => $mine->getId()])->call('cancel', $theirs->getId())->assertNotFound();

        expect($theirs->fresh()->getStatus())->toBe(OrderStatus::Paid);
    });

    it('opens an order from the list and shows it from its own copies', function (): void {
        $this->actingAs($this->customer, 'customer');
        $order = Order::factory()->paid()->create([
            Order::COLUMN_CUSTOMER_ID => $this->customer->getId(),
            Order::COLUMN_NUMBER => 'HUT-140508-000777',
            Order::COLUMN_ADDRESS_SNAPSHOT => ['title' => 'خانه', 'province' => 'تهران', 'city' => 'تهران', 'main_street' => 'ولیعصر', 'plaque' => '12', 'receiver_name' => 'سارا رضایی', 'receiver_mobile' => '09123456789', 'postal_code' => '1415934571'],
        ]);
        (new OrderItem)->setOrderId($order->getId())->setProductName('کرم اوره قدیمی')->setSku('SKU-1')->setQuantity(2)
            ->setListPrice(500_000)->setUnitPrice(500_000)->setPaidTotal(1_000_000)->setProductSnapshot([])->save();

        livewire(OrderList::class)->assertSee(route('account.orders.show', $order->getId()), false);
        livewire(OrderDetail::class, ['order' => $order->getId()])
            ->assertSee('همه سفارش‌ها')
            ->assertDontSee('حساب من')
            ->assertSee(['HUT-140508-000777', 'کرم اوره قدیمی', 'تهران، تهران، خیابان ولیعصر، پلاک ۱۲', 'سارا رضایی', 'لغو سفارش']);
    });

    it('never opens another customer\'s order', function (): void {
        $this->actingAs($this->customer, 'customer');

        livewire(OrderDetail::class, ['order' => Order::factory()->create()->getId()])->assertNotFound();
    });

    it('lists only the customer\'s own orders', function (): void {
        $this->actingAs($this->customer, 'customer');
        Order::factory()->create([Order::COLUMN_CUSTOMER_ID => $this->customer->getId(), Order::COLUMN_NUMBER => 'PH-MINE-1']);
        Order::factory()->create([Order::COLUMN_NUMBER => 'PH-THEIRS-1']);

        livewire(OrderList::class)->assertSee('PH-MINE-1')->assertDontSee('PH-THEIRS-1');
    });
});

describe('order statuses', function (): void {
    it('allows only the agreed moves per actor', function (OrderStatus $from, OrderStatus $to, OrderActor $actor, bool $allowed): void {
        expect($from->canMoveTo($to, $actor))->toBe($allowed);
    })->with([
        'system pays a pending order' => [OrderStatus::Pending, OrderStatus::Paid, OrderActor::System, true],
        'system expires a pending order' => [OrderStatus::Pending, OrderStatus::Expired, OrderActor::System, true],
        'admin processes a paid order' => [OrderStatus::Paid, OrderStatus::Processing, OrderActor::Admin, true],
        'customer cancels a paid order' => [OrderStatus::Paid, OrderStatus::Cancelled, OrderActor::Customer, true],
        'customer cancels a processing order' => [OrderStatus::Processing, OrderStatus::Cancelled, OrderActor::Customer, true],
        'customer cannot cancel on the way' => [OrderStatus::OnTheWay, OrderStatus::Cancelled, OrderActor::Customer, false],
        'admin cancels processing' => [OrderStatus::Processing, OrderStatus::Cancelled, OrderActor::Admin, true],
        'admin cannot cancel on the way' => [OrderStatus::OnTheWay, OrderStatus::Cancelled, OrderActor::Admin, false],
        'admin cancels delivered' => [OrderStatus::Delivered, OrderStatus::Cancelled, OrderActor::Admin, true],
        'customer cannot cancel delivered' => [OrderStatus::Delivered, OrderStatus::Cancelled, OrderActor::Customer, false],
        'customer cannot mark processing' => [OrderStatus::Paid, OrderStatus::Processing, OrderActor::Customer, false],
        'admin delivers' => [OrderStatus::OnTheWay, OrderStatus::Delivered, OrderActor::Admin, true],
    ]);
});
