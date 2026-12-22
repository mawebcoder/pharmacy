<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Data\SmsMessageData;
use App\Modules\Notifications\Enums\SmsTemplate;
use App\Modules\Notifications\Jobs\SendSmsJob;
use App\Modules\Orders\Events\OrderPaid;
use App\Modules\Orders\Models\Order;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\Toman;

/**
 * A new order, to staff (owner, 2026-12-22): once it is paid, every mobile in «تنظیمات فروشگاه» › «اعلان سفارش» gets
 * «سفارش جدید» with the order number, the customer's name and the total in toman. Nobody is texted while no mobile is
 * set. Queued on «sms».
 */
final readonly class SendNewOrderSms
{
    public function __construct(
        private StoreSettings $settings,
    ) {}

    public function handle(OrderPaid $event): void
    {
        $mobiles = $this->settings->orderNotifyMobiles();
        $order = $mobiles === [] ? null : Order::query()->find($event->orderId);

        if (! $order instanceof Order || $order->getNumber() === null) {
            return;
        }

        $name = trim((string) ($order->getCustomerSnapshot()['name'] ?? ''));
        $args = [$order->getNumber(), $name !== '' ? $name : 'مشتری', Toman::format($order->getTotal())];

        foreach ($mobiles as $mobile) {
            SendSmsJob::dispatch(new SmsMessageData($mobile, SmsTemplate::NewOrder, $args));
        }
    }
}
