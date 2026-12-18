<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Why a SKU price record was written (roadmap D3.2, S16). Since pricing by discount (owner, 2026-12-17) a record is
 * written for a new SKU, a change of its box price, discount or selling price, a haraj change, or a price Excel upload
 * (Import, owner 2026-12-18); the other cases stay for older records.
 */
enum PriceChangeReason: string implements HasLabel
{
    use LabelledEnum;

    case Initial = 'initial';
    case PriceChanged = 'price_changed';
    case PrintedChanged = 'printed_changed';
    case HarajChanged = 'haraj_changed';
    case CommissionChanged = 'commission_changed';
    case ProviderPriceChanged = 'provider_price_changed';
    case Import = 'import';
    case Recalculated = 'recalculated';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'قیمت اولیه',
            self::PriceChanged => 'تغییر قیمت روی جعبه، تخفیف یا قیمت فروش',
            self::PrintedChanged => 'تغییر قیمت روی جعبه',
            self::HarajChanged => 'تغییر حراج',
            self::CommissionChanged => 'تغییر کمیسیون (قدیمی)',
            self::ProviderPriceChanged => 'تغییر قیمت یا وضعیت تأمین‌کننده (قدیمی)',
            self::Import => 'ورود قیمت از اکسل',
            self::Recalculated => 'محاسبه دوباره',
        };
    }
}
