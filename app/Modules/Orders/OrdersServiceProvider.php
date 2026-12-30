<?php

declare(strict_types=1);

namespace App\Modules\Orders;

use App\Modules\Cart\Contracts\CustomerOrderHistory;
use App\Modules\Orders\Events\OrderCancelled;
use App\Modules\Orders\Events\OrderPaid;
use App\Modules\Orders\Jobs\CheckOrderReturns;
use App\Modules\Orders\Jobs\ExpirePendingOrders;
use App\Modules\Orders\Jobs\MarkDeliveredOrders;
use App\Modules\Orders\Jobs\RemindUnpaidOrders;
use App\Modules\Orders\Listeners\MarkOrderPaid;
use App\Modules\Orders\Listeners\NotifyStaffOfPaidOrder;
use App\Modules\Orders\Listeners\OpenCancelledOrderRefund;
use App\Modules\Orders\Listeners\SettleCancelledOrderRefund;
use App\Modules\Orders\Listeners\SettleOrderDifference;
use App\Modules\Orders\Listeners\SettleReturnRefund;
use App\Modules\Orders\Queries\PlacedOrderHistory;
use App\Modules\Payments\Events\DifferencePaymentSucceeded;
use App\Modules\Payments\Events\PaymentSucceeded;
use App\Modules\Payments\Events\RefundApproved;
use App\Modules\Shared\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class OrdersServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // «First order only» coupons ask the real order history (S23 replaces Cart's NoOrdersYet).
        $this->app->bind(CustomerOrderHistory::class, PlacedOrderHistory::class);
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(PaymentSucceeded::class, MarkOrderPaid::class);
        // A paid order, under the bell of every admin who may open orders (owner, 2026-12-22).
        Event::listen(OrderPaid::class, NotifyStaffOfPaidOrder::class);
        // Edits and refunds (owner, 2026-11-19): a paid difference lowers what is owed; an approved return refund settles it.
        Event::listen(DifferencePaymentSucceeded::class, SettleOrderDifference::class);
        Event::listen(RefundApproved::class, SettleReturnRefund::class);
        // A paid order cancelled: its refund opens for approval, and settles the order when approved (owner, 2026-11-19).
        Event::listen(OrderCancelled::class, OpenCancelledOrderRefund::class);
        Event::listen(RefundApproved::class, SettleCancelledOrderRefund::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // Unpaid orders past their payment window (S23).
            $schedule->job(new ExpirePendingOrders)->everyMinute()->onOneServer();
            // Their payment link by SMS while they can still pay (owner, 2026-12-29).
            $schedule->job(new RemindUnpaidOrders)->everyMinute()->onOneServer();
            // Orders Tipax has delivered become «تحویل شد» (S37, owner 2026-11-19): every night at 00:00 Tehran time.
            $schedule->job(new MarkDeliveredOrders)->dailyAt('00:00')->timezone((string) config('app.display_timezone'))->onOneServer();
            // Returns Tipax is collecting move to «جمع‌آوری شد» / «تحویل انبار» (S27, owner 2026-11-19), with the delivery check.
            $schedule->job(new CheckOrderReturns)->dailyAt('00:00')->timezone((string) config('app.display_timezone'))->onOneServer();
        });
    }
}
