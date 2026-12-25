<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Models\Order;

/**
 * Locks an order's row for the caller's transaction (owner, 2026-12-25). Locking the order locks none of its payments:
 * it works because every transaction that locks an order and its payments takes the order first (the payment callback,
 * opening a payment link, editing an order), so they queue on the order instead of deadlocking on each other.
 */
final readonly class OrderLock
{
    /**
     * Call inside a transaction: the order row stays locked until it commits.
     */
    public function lock(int $orderId): void
    {
        $_ = Order::query()->whereKey($orderId)->lockForUpdate()->value(Order::COLUMN_ID);
    }
}
