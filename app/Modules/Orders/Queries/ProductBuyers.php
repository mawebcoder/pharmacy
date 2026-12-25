<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;

/**
 * Who bought a product, for the «خریدار این محصول» badge on comments (owner, 2026-12-24): a customer with the product
 * in an order that is paid and not cancelled (paid, processing, on the way or delivered), checked when the comment is
 * shown, so a customer who buys after commenting gets the badge too.
 */
final readonly class ProductBuyers
{
    /**
     * @param  list<int>  $customerIds
     * @return list<int> the customers among them who bought the product
     */
    public function among(int $productId, array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return array_values(OrderItem::query()
            ->join('orders', 'orders.'.Order::COLUMN_ID, '=', 'order_items.'.OrderItem::COLUMN_ORDER_ID)
            ->where('order_items.'.OrderItem::COLUMN_PRODUCT_ID, $productId)
            ->whereIn('orders.'.Order::COLUMN_CUSTOMER_ID, array_values(array_unique($customerIds)))
            ->whereIn('orders.'.Order::COLUMN_STATUS, array_map(fn (OrderStatus $status): string => $status->value, ProductSales::SOLD))
            ->distinct()
            ->pluck('orders.'.Order::COLUMN_CUSTOMER_ID)
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }
}
