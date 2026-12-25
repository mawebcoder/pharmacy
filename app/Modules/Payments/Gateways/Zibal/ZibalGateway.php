<?php

declare(strict_types=1);

namespace App\Modules\Payments\Gateways\Zibal;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Contracts\ReturnsPayments;
use App\Modules\Payments\Data\PaymentLinkData;
use App\Modules\Payments\Data\PaymentRequestData;
use App\Modules\Payments\Data\PaymentVerificationData;
use App\Modules\Payments\Exceptions\GatewayUnavailable;
use App\Modules\Payments\Exceptions\ZibalRequestFailed;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Zibal in lazy mode (owner, 2026-12-18) behind the PaymentGateway contract. A payment is opened in rial with an
 * invoice number (the order's number and a suffix of its own) and the customer is sent to Zibal's start page. Nothing
 * Zibal sends back is trusted: whenever the customer returns, Zibal posts its webhook, reconciliation runs or an admin
 * asks, the payment is checked with inquiry first, and verified only when Zibal reports it paid with the payment's own
 * amount and invoice number: status 2, or −1 with «pspStatus» true, which is how Zibal reports a lazy payment the
 * customer has paid and we have not verified yet. A payment that fails a check is never verified, so Zibal returns the money to the card
 * after 20 minutes. When Zibal cannot be reached, or says the payment is still waiting, verify throws
 * GatewayUnavailable and the payment stays pending for ReconcileZibalPayments.
 *
 * A payment the order must not keep (owner, 2026-12-25) is given back: when Zibal never verified it nothing is sent
 * and Zibal returns it after 20 minutes; when Zibal did verify it (our transaction rolled back after verify, or verify
 * answered with another amount) it is refunded through Zibal's refund API, by the system and never an admin. The
 * refund is behind payments.zibal.refund_enabled (ZIBAL_REFUND_ENABLED, off by default): while it is off such a
 * payment is logged and closed without a refund.
 */
final readonly class ZibalGateway implements PaymentGateway, ReturnsPayments
{
    public const string NAME = 'zibal';

    public const string AMOUNT_MISMATCH = 'مبلغ پرداخت با مبلغ سفارش یکی نیست؛ پرداخت تأیید نشد و زیبال آن را به کارت برمی‌گرداند.';

    public const string INVOICE_MISMATCH = 'شماره فاکتور پرداخت با سفارش یکی نیست؛ پرداخت تأیید نشد و زیبال آن را به کارت برمی‌گرداند.';

    public const string NOT_PAID_YET = 'پرداخت هنوز در درگاه زیبال انجام نشده است.';

    public function __construct(
        private ZibalClient $client,
        private ?string $callbackUrl,
        private bool $refundEnabled = false,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function request(PaymentRequestData $request): PaymentLinkData
    {
        $invoiceNumber = self::invoiceNumber($request);

        try {
            $payment = $this->client->request(
                amount: $request->amount,
                callbackUrl: $this->callbackUrl ?: route('payments.callback'),
                description: $request->description,
                invoiceNumber: $invoiceNumber,
                mobile: $request->mobile !== '' ? $request->mobile : null,
            );
        } catch (ZibalRequestFailed $failed) {
            throw GatewayUnavailable::because($failed->getMessage(), $failed);
        }

        return new PaymentLinkData($payment['track_id'], $payment['url'], $invoiceNumber);
    }

    /**
     * The callback's query and the webhook's body are ignored («success» and «status» can be forged): Zibal is asked.
     */
    public function verify(Payment $payment, array $query): PaymentVerificationData
    {
        return $this->confirm($payment);
    }

    /**
     * Checks a payment with inquiry and verifies it when it is paid with the right amount and invoice number.
     *
     * @throws GatewayUnavailable when Zibal cannot be reached, our merchant is refused, or the customer has not paid
     *                            yet; the payment must stay as it is
     */
    public function confirm(Payment $payment): PaymentVerificationData
    {
        $trackId = $payment->getAuthority();

        try {
            $inquiry = $this->client->inquiry($trackId);
        } catch (ZibalRequestFailed $failed) {
            return $this->refused($failed);
        }

        if ($mismatch = $this->mismatch($payment, $inquiry)) {
            return new PaymentVerificationData(paid: false, failureReason: $mismatch);
        }

        return match (ZibalStatus::tryFrom($inquiry['status'])) {
            // Lazy: still −1 after the customer paid, until we verify; pspStatus says whether the bank took the money.
            ZibalStatus::Waiting => $inquiry['psp_paid'] ? $this->verifyPaid($payment, $trackId, $inquiry) : throw GatewayUnavailable::because(self::NOT_PAID_YET),
            ZibalStatus::Verified => $this->paid($inquiry),
            ZibalStatus::PaidNotVerified => $this->verifyPaid($payment, $trackId, $inquiry),
            default => new PaymentVerificationData(paid: false, failureReason: ZibalStatus::messageFor($inquiry['status'])),
        };
    }

    /**
     * Asks Zibal whether it verified the payment, and refunds it when it did.
     */
    public function giveBack(Payment $payment, string $reason): ?string
    {
        try {
            $inquiry = $this->client->inquiry($payment->getAuthority());
        } catch (ZibalRequestFailed $failed) {
            if ($failed->zibalResult === null || ZibalResult::isOurs($failed->zibalResult)) {
                throw GatewayUnavailable::because($failed->getMessage(), $failed);
            }

            // Zibal does not know the payment (e.g. an invalid trackId): it holds no money of it.
            return null;
        }

        if ($inquiry['status'] !== ZibalStatus::Verified->value) {
            return null;
        }

        if (! $this->refundEnabled) {
            Log::critical('Zibal verified a payment the order did not keep; automatic refund is off (ZIBAL_REFUND_ENABLED).', ['payment_id' => $payment->getId(), 'reason' => $reason]);

            return null;
        }

        return $this->refund($payment, $reason);
    }

    /**
     * Zibal's own report on a payment, for «استعلام از زیبال» on the admin order page.
     *
     * @return array{status: int, psp_paid: bool, amount: int, order_id: string|null, ref_number: string|null, card_number: string|null, wage: int|null}
     *
     * @throws ZibalRequestFailed
     */
    public function inquire(Payment $payment): array
    {
        return $this->client->inquiry($payment->getAuthority());
    }

    /**
     * The invoice number Zibal gets as «orderId»: the order's number (or id) and a suffix unique to this attempt, since
     * an order can be paid in more than one attempt.
     */
    public static function invoiceNumber(PaymentRequestData $request): string
    {
        return ($request->orderNumber ?? (string) $request->orderId).'-'.Str::upper(Str::random(6));
    }

    /**
     * @param  array{status: int, psp_paid: bool, amount: int, order_id: string|null, ref_number: string|null, card_number: string|null, wage: int|null}  $inquiry
     */
    private function verifyPaid(Payment $payment, string $trackId, array $inquiry): PaymentVerificationData
    {
        try {
            $verified = $this->client->verify($trackId);
        } catch (ZibalRequestFailed $failed) {
            return $this->refused($failed);
        }

        // Verified in between (another callback won the race): inquiry has already checked amount and invoice.
        if ($verified['result'] === ZibalResult::AlreadyVerified->value) {
            return $this->paid($inquiry);
        }

        // Inquiry said the amount was right; if verify disagrees the money is taken, so it is refunded right away.
        if ($verified['amount'] !== $payment->getAmount() || $verified['status'] !== ZibalStatus::Verified->value) {
            Log::critical('Zibal verified a payment with another amount or status.', ['payment_id' => $payment->getId(), 'amount' => $verified['amount'], 'status' => $verified['status']]);

            try {
                $refundId = $this->refundEnabled ? $this->refund($payment, self::AMOUNT_MISMATCH) : null;
            } catch (GatewayUnavailable $unavailable) {
                Log::critical('Zibal refund of a mismatched payment failed.', ['payment_id' => $payment->getId(), 'reason' => $unavailable->getMessage()]);
                $refundId = null;
            }

            return new PaymentVerificationData(paid: false, failureReason: self::AMOUNT_MISMATCH, gatewayRefundId: $refundId);
        }

        return $this->paid([...$verified, 'wage' => $verified['wage'] ?? $inquiry['wage']]);
    }

    /**
     * @throws GatewayUnavailable
     */
    private function refund(Payment $payment, string $reason): string
    {
        try {
            $refundId = $this->client->refund($payment->getAuthority(), Str::limit($reason, 200, ''));
        } catch (ZibalRequestFailed $failed) {
            Log::error('Zibal refund failed; tried again by reconciliation.', ['payment_id' => $payment->getId(), 'reason' => $failed->getMessage()]);

            throw GatewayUnavailable::because($failed->getMessage(), $failed);
        }

        Log::info('Zibal refunded a payment the order did not keep.', ['payment_id' => $payment->getId(), 'refund_id' => $refundId]);

        return $refundId;
    }

    /**
     * @param  array{amount: int, order_id: string|null}  $inquiry
     */
    private function mismatch(Payment $payment, array $inquiry): ?string
    {
        if ($inquiry['amount'] !== $payment->getAmount()) {
            return self::AMOUNT_MISMATCH;
        }

        if ($payment->getInvoiceNumber() !== null && $inquiry['order_id'] !== $payment->getInvoiceNumber()) {
            return self::INVOICE_MISMATCH;
        }

        return null;
    }

    /**
     * @param  array{ref_number: string|null, card_number: string|null, wage: int|null}  $payment
     */
    private function paid(array $payment): PaymentVerificationData
    {
        return new PaymentVerificationData(
            paid: true,
            refId: $payment['ref_number'],
            cardPan: $payment['card_number'],
            fee: $payment['wage'],
        );
    }

    /**
     * @throws GatewayUnavailable when Zibal did not answer or the problem is ours, not the payment's
     */
    private function refused(ZibalRequestFailed $failed): PaymentVerificationData
    {
        if ($failed->zibalResult === null || ZibalResult::isOurs($failed->zibalResult)) {
            throw GatewayUnavailable::because($failed->getMessage(), $failed);
        }

        return new PaymentVerificationData(paid: false, failureReason: $failed->getMessage());
    }
}
