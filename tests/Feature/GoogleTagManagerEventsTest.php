<?php

declare(strict_types=1);

use App\Modules\Cart\Livewire\CartState;
use App\Modules\Catalog\Livewire\ProductListing;
use App\Modules\Catalog\Livewire\WishlistToggle;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Checkout\Livewire\PaymentResult;
use App\Modules\Identity\Models\Customer;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Enums\PaymentKind;
use App\Modules\Payments\Gateways\Zibal\ZibalStatus;
use App\Modules\Payments\Models\Payment;

use function Pest\Livewire\livewire;

/*
| Google Tag Manager (owner, 2026-12-11): the storefront loads container GTM-MSTTDHZP and the approved GA4 events reach
| its dataLayer through the `analytics` browser event, with items in toman and no personal data; nothing is sent, and
| no snippet rendered, while no container is set.
*/

beforeEach(fn () => config(['services.google_tag_manager.container_id' => 'GTM-MSTTDHZP']));

/**
 * An active product with a brand and one SKU of 1,250,000 rial (125,000 toman).
 */
function trackedSku(): ProductVariant
{
    $product = Product::factory()->active()->for(Brand::factory(), 'brand')->create([Product::COLUMN_NAME_FA => 'کرم اوره', Product::COLUMN_SLUG => 'urea-cream']);

    return ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_PRICE => 1_250_000]);
}

it('loads the container on storefront pages only, and nothing without a container id', function (): void {
    $this->get(route('home'))->assertOk()
        ->assertSee("'dataLayer','GTM-MSTTDHZP'", false)
        ->assertSee('googletagmanager.com/ns.html?id=GTM-MSTTDHZP', false)
        ->assertDontSee('gtag/js', false);
    $this->get('/admin/login')->assertDontSee('googletagmanager.com', false);

    config(['services.google_tag_manager.container_id' => null]);
    $this->get(route('home'))->assertOk()->assertDontSee('googletagmanager.com', false);
});

it('sends view_item with the SKU, brand and price in toman', function (): void {
    $sku = trackedSku();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])
        ->assertDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'view_item'
            && $data['params']['currency'] === 'USD'
            && $data['params']['value'] === 125_000
            && $data['params']['items'][0]['item_id'] === $sku->getSku()
            && $data['params']['items'][0]['item_name'] === 'کرم اوره'
            && $data['params']['items'][0]['price'] === 125_000);
});

it('sends add_to_cart and remove_from_cart for accepted changes, and nothing without a container', function (): void {
    $sku = trackedSku();

    livewire(CartState::class)
        ->dispatch('cart-add', variantId: $sku->getId())
        ->assertDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'add_to_cart' && $data['params']['items'][0]['quantity'] === 1)
        ->dispatch('cart-set', variantId: $sku->getId(), quantity: 0)
        ->assertDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'remove_from_cart' && $data['params']['value'] === 125_000);

    config(['services.google_tag_manager.container_id' => null]);
    livewire(CartState::class)->dispatch('cart-add', variantId: $sku->getId())->assertNotDispatched('analytics');
});

it('sends view_item_list with the list and the place of each product, and filter_list with ids only', function (): void {
    $sku = trackedSku();
    $brand = $sku->getProduct()?->getBrandId();

    livewire(ProductListing::class, ['brandId' => $brand])
        ->assertDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'view_item_list'
            && $data['params']['item_list_id'] === 'brand_'.$brand
            && $data['params']['items'][0]['index'] === 0)
        ->set('inStock', true)
        ->assertDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'filter_list' && $data['params']['filter_type'] === 'in_stock');
});

it('names the product page rails, so view_item_list and select_item show which rail sold', function (): void {
    $product = trackedSku()->getProduct();
    Product::factory()->active()->withVariants()->create([Product::COLUMN_BRAND_ID => $product->getBrandId(), Product::COLUMN_NAME_FA => 'شامپو هم‌برند']);

    livewire('catalog::product-neighbours', ['productId' => $product->getId()])
        ->assertSeeHtml("x-intersect.once=\"\$dispatch('analytics'")
        ->assertSeeHtml('\\u0022name\\u0022:\\u0022view_item_list\\u0022,\\u0022params\\u0022:{\\u0022item_list_id\\u0022:\\u0022pdp_brand\\u0022')
        ->assertSeeHtml('\\u0022name\\u0022:\\u0022select_item\\u0022,\\u0022params\\u0022:{\\u0022item_list_id\\u0022:\\u0022pdp_brand\\u0022');

    config(['services.google_tag_manager.container_id' => null]);
    livewire('catalog::product-neighbours', ['productId' => $product->getId()])->assertSee('شامپو هم‌برند')->assertDontSeeHtml('pdp_brand');
});

it('sends add_to_wishlist when a customer saves a product', function (): void {
    $sku = trackedSku();
    $this->actingAs(Customer::factory()->create(), 'customer');

    livewire(WishlistToggle::class)
        ->call('toggle', $sku->getProductId())
        ->assertDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'add_to_wishlist' && $data['params']['items'][0]['item_id'] === $sku->getSku());
});

it('sends purchase once per paid order, never for an unpaid one, and never with the customer', function (): void {
    $customer = Customer::factory()->create();
    $this->actingAs($customer, 'customer');
    $paid = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $customer->getId(), Order::COLUMN_TOTAL => 2_500_000]);
    $unpaid = Order::factory()->create([Order::COLUMN_CUSTOMER_ID => $customer->getId()]);

    livewire(PaymentResult::class, ['order' => $paid->getId()])
        ->assertDispatched('analytics', function (string $event, array $data) use ($customer): bool {
            $payload = (string) json_encode($data);

            return $data['name'] === 'purchase'
                && $data['params']['value'] === 250_000
                && $data['params']['currency'] === 'USD'
                && ! str_contains($payload, $customer->getMobile())
                && ! array_key_exists('customer_id', $data['params']);
        });
    livewire(PaymentResult::class, ['order' => $paid->getId()])->assertNotDispatched('analytics');
    livewire(PaymentResult::class, ['order' => $unpaid->getId()])
        ->assertNotDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'purchase');
});

/**
 * A finished attempt of the order at the gateway.
 */
function gatewayAttempt(Order $order, PaymentAttemptStatus $status, ?string $failureReason = null): Payment
{
    $payment = (new Payment)->setOrderId($order->getId())->setKind(PaymentKind::Order)->setGateway('zibal')
        ->setAmount($order->getTotal())->setAuthority('A'.$order->getId().fake()->unique()->numberBetween(1, 9999))
        ->setUrl('https://gateway.test/pay')->setStatus($status)->setExpiresAt($order->getExpiresAt());
    $payment->setFailureReason($failureReason)->save();

    return $payment;
}

it('sends payment_failed with why the order was not paid, once per attempt and never with the customer', function (): void {
    $customer = Customer::factory()->create();
    $this->actingAs($customer, 'customer');
    $order = Order::factory()->create([Order::COLUMN_CUSTOMER_ID => $customer->getId(), Order::COLUMN_TOTAL => 2_500_000]);
    $failedWith = fn (string $reason): Closure => function (string $event, array $data) use ($order, $customer, $reason): bool {
        $payload = (string) json_encode($data);

        return $data['name'] === 'payment_failed'
            && $data['params'] === ['transaction_id' => (string) $order->getNumber(), 'currency' => 'USD', 'value' => 250_000, 'payment_type' => $data['params']['payment_type'], 'reason' => $reason]
            && ! str_contains($payload, $customer->getMobile());
    };

    livewire(PaymentResult::class, ['order' => $order->getId()])->assertDispatched('analytics', $failedWith('gateway_unreachable'));

    gatewayAttempt($order, PaymentAttemptStatus::Failed, ZibalStatus::CancelledByPayer->message());
    livewire(PaymentResult::class, ['order' => $order->getId()])->assertDispatched('analytics', $failedWith('cancelled'));
    livewire(PaymentResult::class, ['order' => $order->getId()])->assertNotDispatched('analytics');

    gatewayAttempt($order, PaymentAttemptStatus::Failed, ZibalStatus::InsufficientBalance->message());
    livewire(PaymentResult::class, ['order' => $order->getId()])->assertDispatched('analytics', $failedWith('declined'));

    gatewayAttempt($order, PaymentAttemptStatus::Pending);
    livewire(PaymentResult::class, ['order' => $order->getId()])->assertNotDispatched('analytics');

    $expired = Order::factory()->expired()->create([Order::COLUMN_CUSTOMER_ID => $customer->getId(), Order::COLUMN_TOTAL => 2_500_000]);
    livewire(PaymentResult::class, ['order' => $expired->getId()])
        ->assertDispatched('analytics', fn (string $event, array $data): bool => $data['name'] === 'payment_failed' && $data['params']['reason'] === 'expired');
});
