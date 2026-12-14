<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * The «خرید بر اساس نیاز» group a need tag is listed under in the menus and on /needs (owner, 2026-12-14), in this
 * order.
 */
enum TagMenuGroup: string implements HasLabel
{
    use LabelledEnum;

    case SkinConcern = 'skin_concern';
    case SkinType = 'skin_type';
    case Hair = 'hair';

    public function label(): string
    {
        return match ($this) {
            self::SkinConcern => 'مشکلات پوست',
            self::SkinType => 'نوع پوست',
            self::Hair => 'مو',
        };
    }
}
