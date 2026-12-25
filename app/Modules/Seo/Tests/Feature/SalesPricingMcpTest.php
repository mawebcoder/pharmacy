<?php

declare(strict_types=1);

use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Search\Models\SearchLog;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\PricingListPrices;
use App\Modules\Seo\Mcp\Tools\SalesReport;
use App\Modules\Seo\Mcp\Tools\ShopperSignals;

/**
 * A paid order line: amounts in rial, as the database keeps them.
 */
function soldLine(Order $order, ProductVariant $variant, int $quantity, int $paidUnit, ?int $unitCost = null): OrderItem
{
    $product = $variant->getProduct();
    $item = (new OrderItem)
        ->setOrderId($order->getId())
        ->setProductId($product->getId())
        ->setVariantId($variant->getId())
        ->setProductName($product->getNameFa())
        ->setSku($variant->getSku())
        ->setQuantity($quantity)
        ->setProductSnapshot([])
        ->setUnitCost($unitCost)
        ->setListPrice($paidUnit)
        ->setUnitPrice($paidUnit)
        ->setPaidUnit($paidUnit)
        ->setPaidTotal($paidUnit * $quantity);
    $item->save();

    return $item;
}

it('reports the orders as totals: revenue, basket, new and returning buyers, pairs and margin, never a customer or a cost', function (): void {
    $cleanser = ProductVariant::factory()->for(Product::factory()->active()->state([Product::COLUMN_NAME_FA => 'ژل شستشو']))->create();
    $cream = ProductVariant::factory()->for(Product::factory()->active()->state([Product::COLUMN_NAME_FA => 'کرم مرطوب‌کننده']))->create();

    foreach (range(1, 3) as $ignored) {
        $order = Order::factory()->paid()->create([Order::COLUMN_TOTAL => 3_000_000]);
        soldLine($order, $cleanser, 1, 1_000_000, unitCost: 800_000);
        soldLine($order, $cream, 1, 2_000_000);
    }

    $serum = ProductVariant::factory()->for(Product::factory()->active()->state([Product::COLUMN_NAME_FA => 'سرم ویتامین C']))->create();

    foreach (range(1, 2) as $ignored) {
        soldLine(Order::factory()->paid()->create([Order::COLUMN_TOTAL => 1_000_000]), $serum, 1, 1_000_000);
    }

    $returning = Order::factory()->paid()->create([Order::COLUMN_TOTAL => 1_000_000, Order::COLUMN_PAID_AT => now()->subDays(40)]);
    soldLine($returning, $cleanser, 1, 1_000_000, unitCost: 800_000);
    $again = Order::factory()->paid()->create([Order::COLUMN_CUSTOMER_ID => $returning->getCustomerId(), Order::COLUMN_TOTAL => 1_000_000]);
    soldLine($again, $cleanser, 1, 1_000_000, unitCost: 800_000);
    $unpaid = Order::factory()->expired()->create([Order::COLUMN_TOTAL => 500_000, Order::COLUMN_PLACED_AT => now()->subDays(5)]);

    $cart = (new Cart)->setCustomerId($unpaid->getCustomerId());
    $cart->save();
    (new CartItem)->setCartId($cart->getId())->setVariantId($cream->getId())->setQuantity(2)->setUnitPriceSnapshot(2_000_000)->save();
    Cart::query()->whereKey($cart->getId())->toBase()->update(['updated_at' => now()->subDays(2)]);

    HutanaSeoServer::tool(SalesReport::class, ['days' => 30])->assertOk()
        ->assertSee([
            '"paid_orders":6', '"revenue_toman":1200000', '"aov_toman":200000', '"items_per_order":1.5',
            '"new_buyers":5', '"returning_buyers":1', '"repeat_customer_share":0.167',
            '"expired_unpaid":{"orders":1,"value_toman":50000}',
            '"carts":1', '"signed_in_carts":1', '"value_toman":400000',
            '"name":"ژل شستشو"', '"margin_percent":20', '"orders_together":3', '"lift":1.5',
        ])
        ->assertDontSee(['سارا رضایی', '09123456789', 'unit_cost', 'commission', 'provider', '"number"', 'customer_id']);
});

it('lists every SKU for sale with its prices in toman and margin as a percent, never its cost', function (): void {
    $variant = ProductVariant::factory()->for(Product::factory()->active()->state([Product::COLUMN_NAME_FA => 'ضدآفتاب']))->create([
        ProductVariant::COLUMN_OFFICIAL_PRICE => 1_000_000,
        ProductVariant::COLUMN_PRICE => 900_000,
    ]);
    soldLine(Order::factory()->paid()->create(), $variant, 2, 900_000, unitCost: 630_000);

    HutanaSeoServer::tool(PricingListPrices::class, ['discounted_only' => true])->assertOk()
        ->assertSee(['"product":"ضدآفتاب"', '"box_price_toman":100000', '"price_toman":90000', '"discount_from_box_percent":10', '"margin_percent":30', '"margin_band":"30+"', '"units_90d":2', '"revenue_90d_toman":180000'])
        ->assertDontSee(['63000', '630000', 'unit_cost', 'cost_toman', 'provider', 'commission']);
});

it('tells what shoppers say and search: helpful reviews without their writer, and searches with no result', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_NAME_FA => 'شامپو ضدریزش']);
    ProductReview::factory()->approved()->for($product)->create([ProductReview::COLUMN_BODY => 'بعد از یک ماه ریزش کمتر شد', ProductReview::COLUMN_HELPFUL_COUNT => 7]);
    ProductReview::factory()->for($product)->create();

    foreach (['کرم دور چشم', 'کرم دور چشم', 'شامپو'] as $query) {
        (new SearchLog)->setQuery($query)->setNormalizedQuery($query)->setResultsCount($query === 'شامپو' ? 4 : 0)->save();
    }

    HutanaSeoServer::tool(ShopperSignals::class)->assertOk()
        ->assertSee(['"approved":1', '"waiting":1', '"text":"بعد از یک ماه ریزش کمتر شد"', '"helpful_votes":7', '"zero_result_share":0.667', '"query":"کرم دور چشم","searches":2'])
        ->assertDontSee(['customer_id', 'mobile']);
});
