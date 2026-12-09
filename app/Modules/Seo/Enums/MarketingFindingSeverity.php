<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * How much a finding of a marketing analysis matters, most first.
 */
enum MarketingFindingSeverity: string implements HasLabel
{
    use LabelledEnum;

    case Critical = 'critical';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
    case Info = 'info';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'بحرانی',
            self::High => 'زیاد',
            self::Medium => 'متوسط',
            self::Low => 'کم',
            self::Info => 'اطلاع',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Critical => 'danger',
            self::High => 'warning',
            self::Medium => 'info',
            self::Low, self::Info => 'gray',
        };
    }
}
