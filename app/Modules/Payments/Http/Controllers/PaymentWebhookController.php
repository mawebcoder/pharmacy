<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Actions\HandlePaymentCallback;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Zibal's lazy webhook (owner, 2026-12-18): a JSON POST to the callback address with the trackId. It has no signature,
 * so only the trackId is read and the payment is settled exactly as the customer's return would settle it (inquiry,
 * amount and invoice checks, verify), under the same idempotency lock. Answers with the payment's status.
 */
final class PaymentWebhookController
{
    public function __invoke(Request $request, HandlePaymentCallback $handleCallback): JsonResponse
    {
        $trackId = (string) $request->input('trackId', '');
        $orderId = $handleCallback(['trackId' => $trackId]);

        if ($orderId === null) {
            return response()->json(['status' => 'unknown'], 404);
        }

        $payment = Payment::query()->where(Payment::COLUMN_AUTHORITY, $trackId)->sole();

        return response()->json(['status' => $payment->getStatus()->value]);
    }
}
