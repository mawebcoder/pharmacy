<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Support;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Gateways\Zibal\ZibalStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shared\Support\Toman;

/**
 * The GA4 `payment_failed` of an order the payment result shows unpaid (proposal #22, suggestion #126): its number,
 * total in toman labelled USD, the gateway and why, as `cancelled` (the payer cancelled at the bank; Zibal, Zarinpal
 * and the fake gateway record the same words), `declined` (the bank or the shop refused it), `gateway_unreachable` (no
 * payment link was opened) or `expired` (the order's or the link's window passed). Never the bank's message or the
 * customer. Shoppers who leave at the bank's page never come back to send it.
 */
final class PaymentFailedAnalytics
{
    /**
     * The event's parameters and the key it is sent once under (per attempt, or per order without one), or null
     * when there is nothing to send: the order is paid (or cancelled after paying), or its last attempt has no answer from the bank yet.
     *
     * @return array{key: string, params: array<string, mixed>}|null
     */
    public static function of(Order $order, ?Payment $lastAttempt): ?array
    {
        $status = $order->getStatus();

        if ($status->isPurchase() || $status === OrderStatus::Cancelled || $lastAttempt?->getStatus() === PaymentAttemptStatus::Paid) {
            return null;
        }

        [$key, $reason] = match (true) {
            ! $order->canBePaid() => ['order:'.$order->getId(), 'expired'],
            $lastAttempt === null => ['order:'.$order->getId(), 'gateway_unreachable'],
            $lastAttempt->getStatus() === PaymentAttemptStatus::Expired => ['payment:'.$lastAttempt->getId(), 'expired'],
            $lastAttempt->getStatus() === PaymentAttemptStatus::Failed => [
                'payment:'.$lastAttempt->getId(),
                $lastAttempt->getFailureReason() === ZibalStatus::CancelledByPayer->message() ? 'cancelled' : 'declined',
            ],
            default => [null, null],
        };

        if ($key === null) {
            return null;
        }

        return [
            'key' => $key,
            'params' => [
                'transaction_id' => (string) $order->getNumber(),
                'currency' => 'USD',
                'value' => Toman::fromRial($order->getTotal()),
                'payment_type' => $lastAttempt?->getGateway() ?? (string) config('payments.gateway'),
                'reason' => $reason,
            ],
        ];
    }
}
