<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;

/**
 * Staff opened a paid order (owner, 2026-12-03): it stops counting on the admin menu's «سفارش‌ها». Only the first
 * opening is kept; orders not waiting for staff (unpaid, already in hand) are left as they are.
 */
final class MarkOrderSeen
{
    public function __invoke(Order $order): void
    {
        if ($order->getStatus() !== OrderStatus::Paid || $order->getSeenAt() !== null) {
            return;
        }

        $order->setSeenAt(now())->save();
    }
}
