<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Why a box's stock changed («گردش کارتن», owner 2026-12-22). A box's stock is counted from its first purchase or
 * count; orders packed before that are not taken out.
 */
enum BoxMovementReason: string implements HasLabel
{
    use LabelledEnum;

    case Purchase = 'purchase';
    case Packed = 'packed';
    case Unpacked = 'unpacked';
    case Count = 'count';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'خرید',
            self::Packed => 'بسته‌بندی سفارش',
            self::Unpacked => 'برگشت از سفارش',
            self::Count => 'اصلاح موجودی',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Purchase, self::Unpacked => 'success',
            self::Packed => 'gray',
            self::Count => 'warning',
        };
    }

    /**
     * Whether a box's stock is counted from this row on.
     */
    public function startsTracking(): bool
    {
        return in_array($this, [self::Purchase, self::Count], true);
    }
}
