<?php

declare(strict_types=1);

namespace App\Modules\Payments\Contracts;

use App\Modules\Payments\Exceptions\GatewayUnavailable;
use App\Modules\Payments\Models\Payment;

/**
 * A gateway that can make sure we keep none of a payment's money (owner, 2026-12-25): a second payment of an order
 * already paid, or a payment past its window. A payment the gateway never verified goes back to the card by itself;
 * one it did verify (our transaction rolled back after verify) is refunded through the gateway. The system does this
 * on its own, never an admin.
 */
interface ReturnsPayments
{
    /**
     * @return string|null the gateway's refund id when money had to be sent back, null when the gateway returns it
     *                     by itself or never took it
     *
     * @throws GatewayUnavailable when the gateway cannot be asked or the refund cannot be sent now; the payment must
     *                            stay as it is and be tried again
     */
    public function giveBack(Payment $payment, string $reason): ?string;
}
