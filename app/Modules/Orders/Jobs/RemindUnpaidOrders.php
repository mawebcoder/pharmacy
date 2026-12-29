<?php

declare(strict_types=1);

namespace App\Modules\Orders\Jobs;

use App\Modules\Orders\Enums\OrderSource;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderPaymentLinkRequested;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Queries\OrderPayments;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Texts a site order's payment link once while it is still unpaid (owner, 2026-12-29, marketing suggestion #150): a
 * few minutes after it was placed and before it expires, but never while the customer is on the bank's page (they
 * opened a payment link minutes ago and have not come back). Orders placed in the panel already got their link. Runs
 * every minute.
 */
final class RemindUnpaidOrders implements ShouldQueue
{
    use Queueable;

    public function handle(OrderPayments $payments): void
    {
        $gatewayMinutes = (int) config('payments.reminder.gateway_minutes');

        Order::query()
            ->where(Order::COLUMN_STATUS, OrderStatus::Pending)
            ->where(Order::COLUMN_SOURCE, OrderSource::Site)
            ->whereNull(Order::COLUMN_PAYMENT_REMINDED_AT)
            ->where(Order::COLUMN_PLACED_AT, '<=', now()->subMinutes((int) config('payments.reminder.after_minutes')))
            ->where(Order::COLUMN_EXPIRES_AT, '>', now()->addMinutes((int) config('payments.reminder.min_left_minutes')))
            ->each(function (Order $order) use ($payments, $gatewayMinutes): void {
                if ($payments->isAtGateway($order->getId(), $gatewayMinutes)) {
                    return;
                }

                $order->setPaymentRemindedAt(now())->save();
                OrderPaymentLinkRequested::dispatch($order->getId());
            });
    }
}
