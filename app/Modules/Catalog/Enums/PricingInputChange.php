<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Which Catalog input of many SKUs' prices changed (roadmap D3.2): Pricing recalculates them in the background. A
 * single SKU's box price, discount, selling price and haraj are saved straight to its price records
 * (SaveProductVariant).
 */
enum PricingInputChange: string implements HasLabel
{
    use LabelledEnum;

    case Haraj = 'haraj';
    // «ناموجود (دستی)» released: Pricing decides the stock from the price again (owner, 2026-12-02).
    case StockReleased = 'stock_released';

    public function label(): string
    {
        return match ($this) {
            self::Haraj => 'تغییر حراج',
            self::StockReleased => 'بازگشت موجودی از حالت دستی',
        };
    }
}
