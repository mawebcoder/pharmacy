<?php

declare(strict_types=1);

namespace App\Modules\Payments\Jobs;

use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Gateways\Zibal\ZibalGateway;
use App\Modules\Payments\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Closes payment attempts whose window passed without a callback (roadmap D7, S23). Runs every minute. While Zibal is
 * the gateway its payments are left to ReconcileZibalPayments (owner, 2026-12-25), which expires them through
 * HandlePaymentCallback after asking Zibal, so a payment Zibal verified is refunded and never just closed.
 */
final class ExpireStalePayments implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Payment::query()
            ->where(Payment::COLUMN_STATUS, PaymentAttemptStatus::Pending)
            ->where(Payment::COLUMN_EXPIRES_AT, '<=', now())
            ->when(config('payments.gateway') === ZibalGateway::NAME, fn (Builder $query): Builder => $query->where(Payment::COLUMN_GATEWAY, '!=', ZibalGateway::NAME))
            ->update([Payment::COLUMN_STATUS => PaymentAttemptStatus::Expired, 'updated_at' => now()]);
    }
}
