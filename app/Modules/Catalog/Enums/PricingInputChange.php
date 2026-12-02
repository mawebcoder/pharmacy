<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Which Catalog input of a SKU's price changed (roadmap D3.2): Pricing recalculates the price on each.
 */
enum PricingInputChange: string implements HasLabel
{
    use LabelledEnum;

    case Created = 'created';
    case Printed = 'printed';
    case Haraj = 'haraj';
    case Commission = 'commission';
    // «ناموجود (دستی)» released: Pricing decides the stock from the suppliers again (owner, 2026-12-02).
    case StockReleased = 'stock_released';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'تنوع جدید',
            self::Printed => 'تغییر قیمت روی جعبه',
            self::Haraj => 'تغییر حراج',
            self::Commission => 'تغییر کمیسیون',
            self::StockReleased => 'بازگشت موجودی از حالت دستی',
        };
    }
}
