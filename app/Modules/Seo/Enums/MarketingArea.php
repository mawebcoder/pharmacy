<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * The part of marketing a finding or a suggestion is about, on the «تحلیل‌ها» and «پیشنهادها» pages of the marketing
 * panel (hutana-marketing-analysis).
 */
enum MarketingArea: string implements HasLabel
{
    use LabelledEnum;

    case Search = 'search';
    case LandingPages = 'landing_pages';
    case Technical = 'technical';
    case Content = 'content';
    case Analytics = 'analytics';
    case Conversion = 'conversion';
    case Paid = 'paid';
    case Feed = 'feed';
    case Local = 'local';
    case Catalog = 'catalog';
    case Margin = 'margin';
    case Competitors = 'competitors';
    case Demand = 'demand';

    public function label(): string
    {
        return match ($this) {
            self::Search => 'جستجو و نیت کاربر',
            self::LandingPages => 'صفحه‌های ورود و هم‌پوشانی',
            self::Technical => 'فنی، خزش و اسکیما',
            self::Content => 'محتوا و کلیدواژه',
            self::Analytics => 'آنالیتیکس و ردیابی',
            self::Conversion => 'نرخ تبدیل و قیف خرید',
            self::Paid => 'تبلیغات کلیکی',
            self::Feed => 'فید محصولات و مرچنت',
            self::Local => 'محلی و اعتبار',
            self::Catalog => 'کاتالوگ و موجودی',
            self::Margin => 'سود و اقتصاد واحد',
            self::Competitors => 'رقیبان و سایت‌های هم‌جوار',
            self::Demand => 'تقاضا، روند و فصل',
        };
    }
}
