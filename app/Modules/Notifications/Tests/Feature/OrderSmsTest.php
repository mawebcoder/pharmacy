<?php

declare(strict_types=1);

use App\Modules\Notifications\Enums\SmsTemplate;
use App\Modules\Notifications\Jobs\SendSmsJob;
use App\Modules\Orders\Actions\ChangeOrderStatus;
use App\Modules\Orders\Enums\OrderActor;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderOnItsWay;
use App\Modules\Orders\Events\OrderPaid;
use App\Modules\Orders\Models\Order;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\Toman;
use Illuminate\Support\Facades\Queue;

/*
| Order news by SMS (roadmap S37, owner 2026-11-19): «پرداخت سفارش» and «ارسال سفارش» with the Tipax tracking code.
*/

beforeEach(function (): void {
    Queue::fake();
});

it('texts the customer their name and the order number when the order is paid', function (): void {
    $order = Order::factory()->paid()->create([Order::COLUMN_NUMBER => 'HUT-140508-000123', Order::COLUMN_CUSTOMER_SNAPSHOT => ['name' => 'سارا رضایی', 'mobile' => '09123456789']]);

    event(new OrderPaid($order->getId()));

    Queue::assertPushedOn(SendSmsJob::QUEUE, SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::OrderPaid
        && $job->message->mobile === '09123456789'
        && $job->message->args === ['سارا رضایی', 'HUT-140508-000123']);
});

it('texts the name, order number and Tipax tracking code when the order is on its way', function (): void {
    $order = Order::factory()->paid()->create([Order::COLUMN_NUMBER => 'HUT-140508-000124', Order::COLUMN_TRACKING_CODE => '940512345678901234']);

    event(new OrderOnItsWay($order->getId()));

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::OrderOnTheWay
        && $job->message->args === ['سارا رضایی', 'HUT-140508-000124', '940512345678901234']);
});

it('adds a link to the order page, where the invoice is, once the shipped pattern has it', function (): void {
    config(['sms.order_link_in_shipped' => true]);
    $order = Order::factory()->paid()->create([Order::COLUMN_NUMBER => 'HUT-140508-000125', Order::COLUMN_TRACKING_CODE => '940512345678901235']);

    event(new OrderOnItsWay($order->getId()));

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::OrderOnTheWay
        && $job->message->args === ['سارا رضایی', 'HUT-140508-000125', '940512345678901235', route('account.orders.show', $order->getId())]);
    expect(SmsTemplate::OrderOnTheWay->customerMessage(['سارا رضایی', 'HUT-140508-000125', '940512345678901235'])['body'] ?? '')
        ->toContain('فاکتور کاغذی همراه بسته نمی‌فرستیم');
});

it('keeps trying order news for an hour, but a sign-in code only for a minute', function (): void {
    expect(SmsTemplate::OrderPaid->expiresAfterSeconds())->toBe(3600)
        ->and(SmsTemplate::Otp->expiresAfterSeconds())->toBe(60)
        ->and(SmsTemplate::OrderOnTheWay->isSecret())->toBeFalse();
});

it('calls a customer who gave no name «مشتری»', function (): void {
    $order = Order::factory()->paid()->create([Order::COLUMN_NUMBER => 'HUT-140508-000125', Order::COLUMN_CUSTOMER_SNAPSHOT => ['name' => null, 'mobile' => '09123456789']]);

    event(new OrderPaid($order->getId()));

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->args === ['مشتری', 'HUT-140508-000125']);
});

it('texts the name and order number when an order is cancelled, by the customer or an admin', function (): void {
    $order = Order::factory()->paid()->create([Order::COLUMN_NUMBER => 'HUT-140508-000126']);

    app(ChangeOrderStatus::class)($order, OrderStatus::Cancelled, OrderActor::Admin, 1);

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::OrderCancelled
        && $job->message->args === ['سارا رضایی', 'HUT-140508-000126']);
});

it('texts every mobile in «اعلان سفارش» the order number, name and total when an order is paid', function (): void {
    app(SaveStoreSettings::class)([StoreSettings::ORDER_NOTIFY_MOBILES => ['09121110000', '09352220000']]);
    $order = Order::factory()->paid()->create([Order::COLUMN_NUMBER => 'HUT-140508-000123', Order::COLUMN_TOTAL => 12_500_000]);

    event(new OrderPaid($order->getId()));

    foreach (['09121110000', '09352220000'] as $mobile) {
        Queue::assertPushedOn(SendSmsJob::QUEUE, SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::NewOrder
            && $job->message->mobile === $mobile
            && $job->message->args === ['HUT-140508-000123', 'سارا رضایی', Toman::format(12_500_000)]);
    }
});

it('texts no staff about a paid order while «اعلان سفارش» is empty', function (): void {
    event(new OrderPaid(Order::factory()->paid()->create()->getId()));

    Queue::assertNotPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::NewOrder);
});
