<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Carbon\CarbonInterface;

/**
 * Units sold per product, for other modules (roadmap S39 popularity): quantities in orders paid since a moment and not
 * cancelled (paid, processing, on the way or delivered).
 */
final readonly class ProductSales
{
    public const array SOLD = [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::OnTheWay, OrderStatus::Delivered];

    /**
     * @return array<int, int> product id => units
     */
    public function unitsSince(CarbonInterface $since): array
    {
        return $this->units(OrderItem::COLUMN_PRODUCT_ID, $since);
    }

    /**
     * Units sold over all time (owner, 2026-12-02: each unit sold is a point for its product and its SKU).
     *
     * @return array<int, int> product id => units
     */
    public function allTimeUnitsByProduct(): array
    {
        return $this->units(OrderItem::COLUMN_PRODUCT_ID);
    }

    /**
     * @return array<int, int> variant id => units
     */
    public function allTimeUnitsByVariant(): array
    {
        return $this->units(OrderItem::COLUMN_VARIANT_ID);
    }

    /**
     * @return array<int, int> id in that order item column => units
     */
    private function units(string $column, ?CarbonInterface $since = null): array
    {
        return array_map(intval(...), OrderItem::query()
            ->join('orders', 'orders.'.Order::COLUMN_ID, '=', 'order_items.'.OrderItem::COLUMN_ORDER_ID)
            ->when($since !== null, fn ($query) => $query->where('orders.'.Order::COLUMN_PAID_AT, '>=', $since))
            ->whereIn('orders.'.Order::COLUMN_STATUS, array_map(fn (OrderStatus $status): string => $status->value, self::SOLD))
            ->whereNotNull('order_items.'.$column)
            ->groupBy('order_items.'.$column)
            ->selectRaw($column === OrderItem::COLUMN_VARIANT_ID
                ? 'order_items.variant_id as id, sum(order_items.quantity) as units'
                : 'order_items.product_id as id, sum(order_items.quantity) as units')
            ->pluck('units', 'id')
            ->all());
    }
}
