<?php

declare(strict_types=1);

namespace App\Modules\Payments\Actions;

use App\Modules\Orders\Queries\OrderDifferenceDue;
use App\Modules\Orders\Queries\OrderLock;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Contracts\ReturnsPayments;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Enums\PaymentKind;
use App\Modules\Payments\Events\DifferencePaymentSucceeded;
use App\Modules\Payments\Events\PaymentSucceeded;
use App\Modules\Payments\Exceptions\GatewayUnavailable;
use App\Modules\Payments\Models\Payment;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The customer is back from the gateway (roadmap D7.2, D7.5). The order's attempts are locked together and this one is
 * verified with the gateway; a verified one becomes paid and PaymentSucceeded is sent (once, even if the callback
 * repeats); otherwise it fails and the order stays payable until it expires. Returns the order id, or null for an
 * unknown authority.
 *
 * Before verifying, three checks (owner, 2026-12-25), the same for the customer's return, Zibal's webhook,
 * reconciliation and an admin's recheck: the payment is still pending, its window has not passed, and the order does
 * not already have it: an order payment when another order payment is paid (owner, 2026-11-15), a difference payment
 * when the order no longer owes its amount. A payment that fails a check is never verified and its money goes back to
 * the card by the system, never an admin: the gateway returns an unverified payment by itself (Zibal after 20
 * minutes), and one the gateway did verify (our transaction rolled back after verify) is refunded through it
 * (ReturnsPayments). When the gateway cannot be asked the payment stays pending, and reconciliation, every minute,
 * tries again.
 *
 * The customer's return, Zibal's webhook, reconciliation and an admin's inquiry can arrive together (owner,
 * 2026-12-18), so an order's payments are settled one at a time under an idempotency lock on the order (owner,
 * 2026-12-25): a second caller waits for the first and then finds the payment settled, two payments of one order are
 * never verified at once, and the gateway is never asked to verify one payment twice at once. A caller that cannot get
 * the lock in time leaves the payment as it is for the holder or reconciliation to settle. The authority is
 * «Authority» (Zarinpal, the fake gateway) or «trackId» (Zibal).
 *
 * The gateways take no deadline with a request (owner, 2026-12-18), so the deadline is kept here: a payment whose
 * window has passed is expired, never verified.
 */
final readonly class HandlePaymentCallback
{
    public const string ALREADY_PAID = 'این سفارش قبلاً پرداخت شده است؛ مبلغ این پرداخت خودکار به کارت شما برمی‌گردد.';

    public const string DIFFERENCE_ALREADY_PAID = 'مابه‌التفاوت این سفارش قبلاً پرداخت شده است؛ مبلغ این پرداخت خودکار به کارت شما برمی‌گردد.';

    /**
     * Sent with a refund of a payment that came back after its window, so it is not the customer's message.
     */
    private const string EXPIRED = 'مهلت پرداخت سفارش گذشته بود.';

    /**
     * How long one settlement may hold an authority's lock, and how long another caller waits for it (seconds).
     */
    private const int LOCK_SECONDS = 60;

    private const int LOCK_WAIT_SECONDS = 20;

    public function __construct(
        private PaymentGateway $gateway,
        private OrderLock $orderLock,
        private OrderDifferenceDue $differenceDue,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     */
    #[\NoDiscard]
    public function __invoke(array $query): ?int
    {
        $authority = (string) ($query['Authority'] ?? $query['trackId'] ?? '');

        if ($authority === '') {
            return null;
        }

        $orderId = Payment::query()->where(Payment::COLUMN_AUTHORITY, $authority)->value(Payment::COLUMN_ORDER_ID);

        if ($orderId === null) {
            return null;
        }

        try {
            return Cache::lock('payment-settle:order:'.$orderId, self::LOCK_SECONDS)
                ->block(self::LOCK_WAIT_SECONDS, fn (): int => $this->settle($authority, $query, (int) $orderId));
        } catch (LockTimeoutException) {
            return (int) $orderId;
        }
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function settle(string $authority, array $query, int $orderId): int
    {
        return DB::transaction(function () use ($authority, $query, $orderId): int {
            // The order first, then its payments, as everywhere else (OrderLock): PaymentSucceeded marks the order
            // paid in this transaction, and an order edit locks the order before closing its links.
            $this->orderLock->lock($orderId);

            // Every attempt of the order, locked in one go, so two callbacks of one order never both succeed.
            $attempts = Payment::query()->where(Payment::COLUMN_ORDER_ID, $orderId)->orderBy(Payment::COLUMN_ID)->lockForUpdate()->get();
            /** @var Payment $payment */
            $payment = $attempts->first(fn (Payment $attempt): bool => $attempt->getAuthority() === $authority);

            if ($payment->getStatus() !== PaymentAttemptStatus::Pending) {
                return $payment->getOrderId();
            }

            if (! $payment->getExpiresAt()->isFuture()) {
                return $this->refuse($payment, PaymentAttemptStatus::Expired, self::EXPIRED);
            }

            // One paid order payment per order; a difference after an edit is paid on its own (owner, 2026-11-19).
            if ($payment->getKind() === PaymentKind::Order
                && $attempts->contains(fn (Payment $attempt): bool => $attempt->getKind() === PaymentKind::Order && $attempt->getStatus() === PaymentAttemptStatus::Paid)) {
                return $this->refuse($payment, PaymentAttemptStatus::Failed, self::ALREADY_PAID);
            }

            // A difference is kept only while the order still owes it: a second payment of it goes back.
            if ($payment->getKind() === PaymentKind::Difference && $this->differenceDue->of($orderId) < $payment->getAmount()) {
                return $this->refuse($payment, PaymentAttemptStatus::Failed, self::DIFFERENCE_ALREADY_PAID);
            }

            try {
                $verification = $this->gateway->verify($payment, $query);
            } catch (GatewayUnavailable) {
                // Not answered: the payment stays pending, and reconciliation settles it once the gateway answers.
                return $payment->getOrderId();
            }

            if ($verification->paid) {
                $payment->setStatus(PaymentAttemptStatus::Paid)
                    ->setRefId($verification->refId)
                    ->setCardPan($verification->cardPan)
                    ->setCardHash($verification->cardHash)
                    ->setFeeType($verification->feeType)
                    ->setFee($verification->fee)
                    ->setVerifiedAt(now())
                    ->save();

                $payment->getKind() === PaymentKind::Difference
                    ? event(new DifferencePaymentSucceeded($payment->getOrderId(), $payment->getId(), $payment->getAmount()))
                    : event(new PaymentSucceeded($payment->getOrderId(), $payment->getId()));
            } else {
                $payment->setStatus(PaymentAttemptStatus::Failed)
                    ->setFailureReason($verification->failureReason)
                    ->setFailedAt(now())
                    ->setGatewayRefundId($verification->gatewayRefundId)
                    ->setGatewayRefundedAt($verification->gatewayRefundId === null ? null : now())
                    ->save();
            }

            return $payment->getOrderId();
        });
    }

    /**
     * Closes a payment the order must not keep, never verified, after making sure its money goes back to the card:
     * when the gateway cannot be asked or the refund cannot be sent now, the payment stays pending and reconciliation
     * tries again.
     */
    private function refuse(Payment $payment, PaymentAttemptStatus $status, string $reason): int
    {
        try {
            $refundId = $this->gateway instanceof ReturnsPayments ? $this->gateway->giveBack($payment, $reason) : null;
        } catch (GatewayUnavailable) {
            return $payment->getOrderId();
        }

        $payment->setStatus($status)
            ->setGatewayRefundId($refundId)
            ->setGatewayRefundedAt($refundId === null ? null : now());

        if ($status === PaymentAttemptStatus::Failed) {
            $payment->setFailureReason($reason)->setFailedAt(now());
        }

        $payment->save();

        return $payment->getOrderId();
    }
}
