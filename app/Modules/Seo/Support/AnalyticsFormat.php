<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Shared\Support\PersianDigits;

/**
 * GA4 figures and names as the marketing panel shows them: amounts in toman (GA4 holds them labelled USD), durations
 * as minutes and seconds, and Persian names for GA4's channels, devices, visitor types and weekdays. Counts, rates and
 * changes use SearchConsoleFormat.
 */
final class AnalyticsFormat
{
    public const array CHANNEL_LABELS = [
        'Organic Search' => 'جستجوی گوگل (رایگان)',
        'Direct' => 'مستقیم',
        'Referral' => 'سایت‌های دیگر',
        'Organic Social' => 'شبکه‌های اجتماعی',
        'Paid Search' => 'تبلیغ در جستجو',
        'Paid Social' => 'تبلیغ در شبکه‌های اجتماعی',
        'Email' => 'ایمیل',
        'SMS' => 'پیامک',
        'Display' => 'تبلیغ نمایشی',
        'Organic Video' => 'ویدئو',
        'Organic Shopping' => 'خرید گوگل',
        'Unassigned' => 'نامشخص',
        '(other)' => 'دیگر',
    ];

    public const array DEVICE_LABELS = ['mobile' => 'موبایل', 'desktop' => 'کامپیوتر', 'tablet' => 'تبلت', 'smart tv' => 'تلویزیون'];

    public const array USER_TYPE_LABELS = ['new' => 'بازدیدکنندهٔ تازه', 'returning' => 'بازدیدکنندهٔ برگشتی', '(not set)' => 'نامشخص'];

    /** GA4's dayOfWeek: 0 is Sunday. */
    public const array WEEKDAY_LABELS = ['0' => 'یکشنبه', '1' => 'دوشنبه', '2' => 'سه‌شنبه', '3' => 'چهارشنبه', '4' => 'پنجشنبه', '5' => 'جمعه', '6' => 'شنبه'];

    public const array FILTER_TYPE_LABELS = [
        'brand' => 'برند', 'tag' => 'برچسب (نیاز و ترکیب)', 'attribute' => 'ویژگی', 'price' => 'قیمت', 'in_stock' => 'فقط موجود', 'discount' => 'تخفیف', 'flash_deal' => 'پیشنهاد لحظه‌ای',
    ];

    public const array METHOD_LABELS = ['whatsapp' => 'واتساپ', 'telegram' => 'تلگرام', 'sms' => 'پیامک'];

    /**
     * An amount GA4 holds labelled USD, which is toman, e.g. 1450000 → «۱٬۴۵۰٬۰۰۰ تومان».
     */
    public static function toman(int|float|null $amount): string
    {
        return $amount === null ? '—' : SearchConsoleFormat::number($amount).' تومان';
    }

    /**
     * Seconds as minutes and seconds, e.g. 96.4 → «۱:۳۶».
     */
    public static function duration(int|float|null $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        $whole = (int) round((float) $seconds);

        return PersianDigits::toPersian(sprintf('%d:%02d', intdiv($whole, 60), $whole % 60));
    }

    public static function channel(string $channel): string
    {
        return self::CHANNEL_LABELS[$channel] ?? $channel;
    }

    public static function device(string $device): string
    {
        return self::DEVICE_LABELS[$device] ?? $device;
    }

    /**
     * A share between 0 and 1 of two counts, or null when the second is 0.
     */
    public static function share(int|float $part, int|float $whole): ?float
    {
        return (float) $whole === 0.0 ? null : round((float) $part / (float) $whole, 4);
    }
}
