<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use Ariaieboy\Jalali\Jalali;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Formats timestamps (stored in UTC) as Jalali dates in the display timezone (Asia/Tehran).
 */
final class JalaliDate
{
    /**
     * How every page shows a date with its time (owner, 2026-12-13): «بیست‌وهشتم آبان ۱۴۰۵، ۱۳:۴۸».
     */
    public const string DATE_TIME = 'j F Y، H:i';

    /**
     * How every page shows a date alone: «بیست‌وهشتم آبان ۱۴۰۵».
     */
    public const string DATE = 'j F Y';

    /**
     * The day of the month as an ordinal word, written before the month's name (owner, 2026-12-13).
     */
    private const array ORDINAL_DAYS = [
        1 => 'یکم', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم',
        'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم',
        'بیست‌ویکم', 'بیست‌ودوم', 'بیست‌وسوم', 'بیست‌وچهارم', 'بیست‌وپنجم', 'بیست‌وششم', 'بیست‌وهفتم', 'بیست‌وهشتم', 'بیست‌ونهم', 'سی‌ام',
        'سی‌ویکم',
    ];

    /**
     * Latin digits, for data and comparisons: "1405/08/15".
     */
    public static function format(DateTimeInterface $date, string $format = 'Y/m/d'): string
    {
        $local = Carbon::instance($date)->setTimezone((string) config('app.display_timezone'));

        return Jalali::fromCarbon($local)->format($format);
    }

    /**
     * Persian digits, for the UI, with the day before a month's name as an ordinal word: "پانزدهم آبان ۱۴۰۵".
     */
    public static function display(?DateTimeInterface $date, string $format = self::DATE): string
    {
        if (! $date instanceof DateTimeInterface) {
            return '';
        }

        $day = self::ORDINAL_DAYS[(int) self::format($date, 'j')];
        $parts = array_map(fn (string $part): string => $part === '' ? '' : self::format($date, $part), explode('j F', $format));

        return PersianDigits::toPersian(implode($day.' '.self::format($date, 'F'), $parts));
    }

    /**
     * The date and time the way every page shows them: "پانزدهم آبان ۱۴۰۵، ۱۴:۰۰".
     */
    public static function dateTime(?DateTimeInterface $date): string
    {
        return self::display($date, self::DATE_TIME);
    }
}
