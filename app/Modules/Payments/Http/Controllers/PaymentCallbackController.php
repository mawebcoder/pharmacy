<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Actions\HandlePaymentCallback;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where the gateway sends the customer back (roadmap D7.5): public, and every decision comes from verifying with the
 * gateway. Zarinpal and the fake gateway come back with GET; Zibal's lazy mode sends the customer's browser back with
 * a form POST (owner, 2026-12-18), so both read the query and the body. The browser ends on the order's payment result
 * page; a JSON post (a server-to-server webhook) gets the payment's status instead, or 404 for an unknown trackId.
 */
final class PaymentCallbackController
{
    public function __invoke(Request $request, HandlePaymentCallback $handleCallback): RedirectResponse|JsonResponse
    {
        $orderId = $handleCallback($request->input());

        if ($request->isJson()) {
            $payment = Payment::query()->where(Payment::COLUMN_AUTHORITY, (string) $request->input('trackId', ''))->first();

            return $orderId === null || $payment === null
                ? response()->json(['status' => 'unknown'], 404)
                : response()->json(['status' => $payment->getStatus()->value]);
        }

        return $orderId === null ? redirect()->route('home') : redirect()->route('checkout.result', $orderId);
    }
}
