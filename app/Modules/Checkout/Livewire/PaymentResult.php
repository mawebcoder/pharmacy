<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Livewire;

use App\Modules\Checkout\Support\PaymentFailedAnalytics;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Livewire\Concerns\HandlesOrderActions;
use App\Modules\Orders\Support\PurchaseAnalytics;
use App\Modules\Payments\Queries\OrderPayments;
use App\Modules\Shared\Livewire\Concerns\SendsAnalyticsEvents;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * Where the customer lands after the gateway (roadmap B9.8, S23): paid (order number with copy, payment reference,
 * «پیگیری سفارش»), not paid yet (the reason, or that the gateway could not be reached, and «تلاش دوباره» until the
 * order expires) or expired («سفارش دوباره»).
 * Only the order's owner sees it. A paid order sends GA4 purchase once (owner, 2026-12-11): the ids already sent are
 * kept in the session, so a reload or a second visit sends nothing. An unpaid one sends payment_failed with why
 * (PaymentFailedAnalytics, proposal #22), once per attempt the same way.
 */
final class PaymentResult extends Component
{
    use HandlesOrderActions;
    use Interactions;
    use SendsAnalyticsEvents;

    public const string PURCHASES_SENT_SESSION_KEY = 'analytics.purchases_sent';

    public const string FAILURES_SENT_SESSION_KEY = 'analytics.payment_failures_sent';

    public int $orderId;

    public function mount(int $order, OrderPayments $payments): void
    {
        $owned = $this->ownOrder($order);
        $this->orderId = $owned->getId();
        $sent = (array) session(self::PURCHASES_SENT_SESSION_KEY, []);

        if ($owned->getPaymentStatus() === PaymentStatus::Paid) {
            if (! in_array($this->orderId, $sent, true)) {
                $this->sendAnalyticsEvent('purchase', PurchaseAnalytics::params($owned));
                session()->put(self::PURCHASES_SENT_SESSION_KEY, [...$sent, $this->orderId]);
            }

            return;
        }

        $failure = PaymentFailedAnalytics::of($owned, $payments->lastAttempt($this->orderId));
        $failuresSent = (array) session(self::FAILURES_SENT_SESSION_KEY, []);

        if ($failure !== null && ! in_array($failure['key'], $failuresSent, true)) {
            $this->sendAnalyticsEvent('payment_failed', $failure['params']);
            session()->put(self::FAILURES_SENT_SESSION_KEY, [...$failuresSent, $failure['key']]);
        }
    }

    public function render(OrderPayments $payments): View
    {
        $order = $this->ownOrder($this->orderId);

        return view('checkout::livewire.payment-result', [
            'order' => $order,
            'failureReason' => $payments->lastFailureReason($order->getId()),
            'gatewayReached' => $payments->hasAttempt($order->getId()),
            'reference' => $payments->paidReference($order->getId()),
        ])->title('نتیجه پرداخت');
    }
}
