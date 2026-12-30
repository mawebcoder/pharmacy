<?php

declare(strict_types=1);

use App\Modules\Orders\Enums\OrderSource;
use App\Modules\Orders\Events\OrderPaymentLinkRequested;
use App\Modules\Orders\Jobs\RemindUnpaidOrders;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Enums\PaymentAttemptStatus;
use App\Modules\Payments\Enums\PaymentKind;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\Event;

/*
| The unpaid-order reminder (owner, 2026-12-29): a site order still unpaid 5 minutes after it was placed gets its
| payment link by SMS once, unless the customer is on the bank's page.
*/

beforeEach(function (): void {
    Event::fake([OrderPaymentLinkRequested::class]);
});

function unpaidOrderPlacedMinutesAgo(int $minutes, array $attributes = []): Order
{
    return Order::factory()->create([
        Order::COLUMN_PLACED_AT => now()->subMinutes($minutes),
        Order::COLUMN_EXPIRES_AT => now()->subMinutes($minutes)->addMinutes(15),
        ...$attributes,
    ]);
}

function gatewayAttemptMinutesAgo(Order $order, int $minutes, PaymentAttemptStatus $status = PaymentAttemptStatus::Pending): void
{
    $payment = (new Payment)->setOrderId($order->getId())->setKind(PaymentKind::Order)->setGateway('fake')
        ->setAmount($order->getTotal())->setAuthority('A'.$order->getId().$minutes)->setUrl('https://gateway.test/pay')
        ->setStatus($status)->setExpiresAt($order->getExpiresAt());
    $payment->setCreatedAt(now()->subMinutes($minutes));
    $payment->save();
}

function remindUnpaidOrders(): void
{
    app()->call([new RemindUnpaidOrders, 'handle']);
}

it('texts the payment link of a site order left unpaid, once', function (): void {
    $order = unpaidOrderPlacedMinutesAgo(6);

    remindUnpaidOrders();
    remindUnpaidOrders();

    Event::assertDispatchedTimes(OrderPaymentLinkRequested::class, 1);
    Event::assertDispatched(OrderPaymentLinkRequested::class, fn (OrderPaymentLinkRequested $event): bool => $event->orderId === $order->getId());
    expect($order->refresh()->getPaymentRemindedAt())->not->toBeNull();
});

it('waits while the customer is on the bank page, then texts once they have been gone long enough', function (): void {
    $order = unpaidOrderPlacedMinutesAgo(6);
    gatewayAttemptMinutesAgo($order, 5);

    remindUnpaidOrders();
    Event::assertNotDispatched(OrderPaymentLinkRequested::class);
    expect($order->refresh()->getPaymentRemindedAt())->toBeNull();

    $this->travel(4)->minutes();
    remindUnpaidOrders();
    Event::assertDispatchedTimes(OrderPaymentLinkRequested::class, 1);
});

it('texts a customer who came back from the bank without paying', function (): void {
    $order = unpaidOrderPlacedMinutesAgo(6);
    gatewayAttemptMinutesAgo($order, 2, PaymentAttemptStatus::Failed);

    remindUnpaidOrders();

    Event::assertDispatchedTimes(OrderPaymentLinkRequested::class, 1);
});

it('leaves out orders too new, nearly expired, paid, placed in the panel or already reminded', function (): void {
    unpaidOrderPlacedMinutesAgo(2);
    unpaidOrderPlacedMinutesAgo(13);
    Order::factory()->paid()->create([Order::COLUMN_PLACED_AT => now()->subMinutes(6)]);
    unpaidOrderPlacedMinutesAgo(6, [Order::COLUMN_SOURCE => OrderSource::Panel]);
    unpaidOrderPlacedMinutesAgo(6, [Order::COLUMN_PAYMENT_REMINDED_AT => now()->subMinute()]);

    remindUnpaidOrders();

    Event::assertNotDispatched(OrderPaymentLinkRequested::class);
});
