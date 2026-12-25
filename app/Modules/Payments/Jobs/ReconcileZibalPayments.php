<?php

declare(strict_types=1);

namespace App\Modules\Payments\Jobs;

use App\Modules\Payments\Actions\HandlePaymentCallback;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Gateways\Zibal\ZibalGateway;
use App\Modules\Payments\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Settles pending Zibal payments nobody came back for (owner, 2026-12-18): the customer paid and closed the browser,
 * and the webhook did not arrive. Runs every minute, well inside the 20 minutes Zibal holds a lazy payment before
 * returning it, and sends each pending payment through HandlePaymentCallback, so inquiry, the amount and invoice
 * checks, locking, the one-paid-payment rule and OrderPaid all hold. Payments still waiting stay pending.
 *
 * It is also how the system gives money back by itself (owner, 2026-12-25): a pending payment past its window, or a
 * second payment of an order already paid, is closed only after Zibal is asked, and refunded when Zibal verified it
 * (our transaction rolled back after verify); when Zibal cannot be asked or refuses the refund, it stays pending and is
 * tried again the next minute. ExpireStalePayments leaves Zibal's payments to this job.
 */
final class ReconcileZibalPayments implements ShouldQueue
{
    use Queueable;

    public function handle(HandlePaymentCallback $handleCallback): void
    {
        if (config('payments.gateway') !== ZibalGateway::NAME) {
            return;
        }

        Payment::query()
            ->where(Payment::COLUMN_GATEWAY, ZibalGateway::NAME)
            ->where(Payment::COLUMN_STATUS, PaymentAttemptStatus::Pending)
            ->pluck(Payment::COLUMN_AUTHORITY)
            ->each(function (string $trackId) use ($handleCallback): void {
                $_ = $handleCallback(['trackId' => $trackId]);
            });
    }
}
