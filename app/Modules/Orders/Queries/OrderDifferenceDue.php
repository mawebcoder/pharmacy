<?php

declare(strict_types=1);

namespace App\Modules\Orders\Queries;

use App\Modules\Orders\Models\Order;

/**
 * What the customer still owes on an order after a staff edit raised its total (owner, 2026-11-19), for the payment
 * callback (owner, 2026-12-25): a difference payment is kept only while the order still owes its amount, so a second
 * payment of the same difference is never verified and goes back to the card.
 */
final readonly class OrderDifferenceDue
{
    /**
     * Rial; 0 when nothing is owed or the order does not exist.
     */
    public function of(int $orderId): int
    {
        return (int) Order::query()->whereKey($orderId)->value(Order::COLUMN_DIFFERENCE_DUE);
    }
}
