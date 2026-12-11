<?php

declare(strict_types=1);

namespace App\Modules\Orders\Support;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Shared\Support\Toman;

/**
 * The GA4 `purchase` of a paid order (owner, 2026-12-11): its number as transaction_id, the total paid, shipping and
 * coupon, and its lines as items from what was ordered (not today's catalog), all in toman labelled USD. No customer
 * data. Sent once per order (PaymentResult keeps the numbers already sent in the session).
 */
final class PurchaseAnalytics
{
    /**
     * @return array<string, mixed>
     */
    public static function params(Order $order): array
    {
        $items = $order->items()->get()->map(fn (OrderItem $item): array => array_filter([
            'item_id' => $item->getSku(),
            'item_name' => $item->getProductName(),
            'item_brand' => $item->getBrandName(),
            'item_variant' => $item->getVariantTitle(),
            'price' => Toman::fromRial($item->getUnitPrice()),
            'quantity' => $item->getQuantity(),
        ], fn (mixed $value): bool => $value !== null))->values()->all();

        return array_filter([
            'transaction_id' => (string) $order->getNumber(),
            'currency' => 'USD',
            'value' => Toman::fromRial($order->getTotal()),
            'tax' => 0,
            'shipping' => Toman::fromRial($order->getShippingTotal()),
            'coupon' => $order->getCouponCode(),
            'items' => $items,
        ], fn (mixed $value): bool => $value !== null);
    }
}
