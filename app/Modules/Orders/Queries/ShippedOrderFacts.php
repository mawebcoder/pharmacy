<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;

/**
 * What Shipping's Tipax dashboard needs to know about the orders behind its parcels (owner, 2026-12-12): each order's
 * number, tracking code and status, what customers paid for shipping, and which order a Tipax trace code belongs to.
 */
final readonly class ShippedOrderFacts
{
    /**
     * @param  list<int>  $orderIds
     * @return array<int, array{number: string, tracking_code: string|null, status: OrderStatus}>
     */
    public function for(array $orderIds): array
    {
        $facts = [];

        foreach (Order::query()->whereKey($orderIds)->get() as $order) {
            $facts[$order->getId()] = [
                'number' => (string) $order->getNumber(),
                'tracking_code' => $order->getTrackingCode(),
                'status' => $order->getStatus(),
            ];
        }

        return $facts;
    }

    /**
     * @param  list<int>  $orderIds
     */
    public function shippingCharged(array $orderIds): int
    {
        return (int) Order::query()->whereKey($orderIds)->sum(Order::COLUMN_SHIPPING_TOTAL);
    }

    public function idByNumber(string $number): ?int
    {
        return Order::query()->where(Order::COLUMN_NUMBER, $number)->first()?->getId();
    }
}
