<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * The step of the shopper's way to an order a proposed GA4 event measures (hutana-analytics-events), on «پیشنهاد رویدادها».
 */
enum AnalyticsEventStage: string implements HasLabel
{
    use LabelledEnum;

    case Setup = 'setup';
    case Discovery = 'discovery';
    case Product = 'product';
    case Cart = 'cart';
    case Checkout = 'checkout';
    case Purchase = 'purchase';
    case Account = 'account';
    case Engagement = 'engagement';

    public function label(): string
    {
        return match ($this) {
            self::Setup => 'راه‌اندازی',
            self::Discovery => 'پیدا کردن محصول',
            self::Product => 'صفحهٔ محصول',
            self::Cart => 'سبد خرید',
            self::Checkout => 'تسویه',
            self::Purchase => 'خرید',
            self::Account => 'حساب کاربری',
            self::Engagement => 'تعامل',
        };
    }
}
