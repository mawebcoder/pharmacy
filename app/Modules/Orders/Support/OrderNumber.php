<?php

declare(strict_types=1);

namespace App\Modules\Orders\Support;

use App\Modules\Orders\Models\Order;
use App\Modules\Shared\Support\JalaliDate;
use DateTimeInterface;

/**
 * Human order numbers (roadmap D3.4; owner, 2026-12-18): «HUT-» + Jalali year and month + a random six-digit number,
 * e.g. HUT-140508-482913 for an order placed in Aban 1405. A number already taken is drawn again; the unique index on
 * orders.number catches the rare race between two checkouts.
 */
final class OrderNumber
{
    public static function for(DateTimeInterface $placedAt): string
    {
        $prefix = 'HUT-'.JalaliDate::format($placedAt, 'Ym').'-';

        do {
            $number = $prefix.random_int(100000, 999999);
        } while (Order::query()->where(Order::COLUMN_NUMBER, $number)->exists());

        return $number;
    }
}
