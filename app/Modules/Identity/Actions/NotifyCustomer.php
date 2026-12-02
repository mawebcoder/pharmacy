<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\Customer;
use Illuminate\Notifications\Notification;

/**
 * Keeps a notification for a customer (owner, 2026-11-21: «اعلان‌ها», one per SMS sent to them); nothing when the
 * customer is gone.
 */
final class NotifyCustomer
{
    public function __invoke(int $customerId, Notification $notification): void
    {
        Customer::query()->find($customerId)?->notify($notification);
    }

    /**
     * One notification each for many customers, the customers loaded in one query (owner, 2026-12-02: SMS to many).
     *
     * @param  array<int, Notification>  $notifications  customer id => notification
     */
    public function many(array $notifications): void
    {
        if ($notifications === []) {
            return;
        }

        foreach (Customer::query()->whereKey(array_keys($notifications))->get() as $customer) {
            $customer->notify($notifications[$customer->getId()]);
        }
    }
}
