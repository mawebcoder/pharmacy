<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

/**
 * Where someone joined the waiting list (owner, 2026-12-12): on the cart, where «ادامه خرید» would be, or on /waitlist.
 */
enum WaitlistSource: string
{
    case Cart = 'cart';
    case Page = 'page';

    public function label(): string
    {
        return match ($this) {
            self::Cart => 'سبد خرید',
            self::Page => 'صفحهٔ لیست انتظار',
        };
    }
}
