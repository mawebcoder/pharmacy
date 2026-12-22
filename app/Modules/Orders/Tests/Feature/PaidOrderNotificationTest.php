<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Events\OrderPaid;
use App\Modules\Orders\Listeners\NotifyStaffOfPaidOrder;
use App\Modules\Orders\Models\Order;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Queue;

/*
| A paid order, under the admin panel's bell (owner, 2026-12-22): every active admin who may open orders.
*/

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('notifies super admins and admins who may open orders, nobody else', function (): void {
    $superAdmin = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->create();
    $operator = AdminUser::factory()->withRole(AdminRole::Operator)->create();
    $editor = AdminUser::factory()->withRole(AdminRole::ContentEditor)->create();
    $inactive = AdminUser::factory()->withRole(AdminRole::SuperAdmin)->inactive()->create();
    $order = Order::factory()->paid()->create();

    app(NotifyStaffOfPaidOrder::class)->handle(new OrderPaid($order->getId()));

    expect($superAdmin->notifications()->count())->toBe(1)
        ->and($operator->notifications()->count())->toBe(1)
        ->and($editor->notifications()->count())->toBe(0)
        ->and($inactive->notifications()->count())->toBe(0)
        ->and($operator->notifications()->first()->data)
        ->title->toBe('سفارش جدید پرداخت شد')
        ->body->toContain('سارا رضایی', (string) $order->getNumber());
});

it('queues the notification when an order is paid', function (): void {
    Queue::fake();

    OrderPaid::dispatch(Order::factory()->paid()->create()->getId());

    Queue::assertPushed(CallQueuedListener::class, fn (CallQueuedListener $job): bool => $job->class === NotifyStaffOfPaidOrder::class);
});
