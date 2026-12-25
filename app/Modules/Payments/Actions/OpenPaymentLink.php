<?php

declare(strict_types=1);

namespace App\Modules\Payments\Actions;

use App\Modules\Orders\Queries\OrderLock;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\PaymentRequestData;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Enums\PaymentKind;
use App\Modules\Payments\Exceptions\GatewayUnavailable;
use App\Modules\Payments\Models\Payment;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Gives the link to pay an order (owner, 2026-11-14, 2026-12-25: one active payment link per order, so the customer
 * can never pay one order twice from two links). While the order has an open link of the same kind and amount it is
 * reused; otherwise a new attempt is opened at the gateway, lasting as long as the order accepts payment, and every
 * other open link of the order is closed: a payment made on one anyway is not verified, and the gateway returns it.
 *
 * Links are opened under a lock on the order, held from the check until the new link is saved, so two clicks (or two
 * tabs) wait for each other and the second gets the first one's link. The lock is on the order and not on its payment
 * rows because an order's first click has no row to lock. The gateway is called outside the database transaction, so
 * a slow gateway holds no database locks; the new link is then saved with the order's row locked before its payments,
 * as everywhere else (OrderLock).
 */
final readonly class OpenPaymentLink
{
    public const string REPLACED = 'لینک پرداخت تازه‌ای برای سفارش ساخته شد';

    /**
     * How long one opening may hold the order's lock (longer than a gateway request may take), and how long another
     * click waits for it (seconds).
     */
    private const int LOCK_SECONDS = 30;

    private const int LOCK_WAIT_SECONDS = 20;

    public function __construct(
        private PaymentGateway $gateway,
        private ClosePaymentLinks $closePaymentLinks,
        private OrderLock $orderLock,
    ) {}

    /**
     * @throws GatewayUnavailable
     */
    #[\NoDiscard]
    public function __invoke(PaymentRequestData $request): string
    {
        try {
            return Cache::lock('payment-link:'.$request->orderId, self::LOCK_SECONDS)
                ->block(self::LOCK_WAIT_SECONDS, fn (): string => $this->open($request));
        } catch (LockTimeoutException $timeout) {
            throw GatewayUnavailable::because('لینک پرداخت این سفارش در حال ساخته شدن است.', $timeout);
        }
    }

    /**
     * @throws GatewayUnavailable
     */
    private function open(PaymentRequestData $request): string
    {
        $open = Payment::query()
            ->where(Payment::COLUMN_ORDER_ID, $request->orderId)
            ->whereIn(Payment::COLUMN_KIND, [PaymentKind::Order, PaymentKind::Difference])
            ->where(Payment::COLUMN_STATUS, PaymentAttemptStatus::Pending)
            ->get()
            ->first(fn (Payment $payment): bool => $payment->isOpen()
                && $payment->getKind() === $request->kind
                && $payment->getAmount() === $request->amount);

        if ($open instanceof Payment) {
            return $open->getUrl();
        }

        $link = $this->gateway->request($request);

        return DB::transaction(function () use ($request, $link): string {
            $this->orderLock->lock($request->orderId);
            ($this->closePaymentLinks)($request->orderId, self::REPLACED);

            $payment = (new Payment)
                ->setOrderId($request->orderId)
                ->setKind($request->kind)
                ->setGateway($this->gateway->name())
                ->setAmount($request->amount)
                ->setAuthority($link->authority)
                ->setInvoiceNumber($link->invoiceNumber)
                ->setUrl($link->url)
                ->setStatus(PaymentAttemptStatus::Pending)
                ->setExpiresAt($request->expiresAt);
            $payment->save();

            return $payment->getUrl();
        });
    }
}
