<?php

declare(strict_types=1);

namespace App\Modules\Orders\Listeners;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Events\OrderPaid;
use App\Modules\Orders\Filament\Resources\Orders\OrderResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Shared\Support\Toman;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A paid order, under the admin panel's bell (owner, 2026-12-22): every active admin who may open orders (super
 * admins, and roles with «ViewAny:Order») gets «سفارش جدید پرداخت شد» with its number, customer and total, and a
 * link to the order. In the background, so the payment's return page never waits on it.
 */
final readonly class NotifyStaffOfPaidOrder implements ShouldQueue
{
    public function handle(OrderPaid $event): void
    {
        $order = Order::query()->find($event->orderId);

        if (! $order instanceof Order) {
            return;
        }

        $name = trim((string) ($order->getCustomerSnapshot()['name'] ?? ''));

        $notification = Notification::make()
            ->title('سفارش جدید پرداخت شد')
            ->body('سفارش '.$order->getNumber().' از '.($name !== '' ? $name : 'مشتری').' به مبلغ '.Toman::format($order->getTotal()).'.')
            ->icon('heroicon-o-shopping-bag')
            ->success()
            ->actions([
                Action::make('view')->label('مشاهده سفارش')->url(OrderResource::getUrl('view', ['record' => $order->getId()], panel: 'admin')),
            ])
            ->toDatabase();

        AdminUser::query()
            ->where(AdminUser::COLUMN_IS_ACTIVE, true)
            ->each(function (AdminUser $admin) use ($notification): void {
                if ($admin->can('ViewAny:Order')) {
                    $admin->notify($notification);
                }
            });
    }
}
