<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Shared\Support\PersianDigits;

/**
 * Search Console figures as the marketing panel shows them: Persian digits, thousands grouped, CTR as a percentage,
 * position to one decimal, and changes with their sign.
 */
final class SearchConsoleFormat
{
    public static function number(int|float|null $value): string
    {
        return $value === null ? '—' : PersianDigits::toPersian(number_format((float) $value, 0, '٫', '٬'));
    }

    /**
     * A CTR between 0 and 1 as a percentage, e.g. 0.2857 → «۲۸٫۶٪».
     */
    public static function percent(int|float|null $ctr): string
    {
        return $ctr === null ? '—' : PersianDigits::toPersian(number_format((float) $ctr * 100, 1, '٫', '٬')).'٪';
    }

    public static function position(int|float|null $position): string
    {
        return $position === null || (float) $position === 0.0 ? '—' : PersianDigits::toPersian(number_format((float) $position, 1, '٫', '٬'));
    }

    /**
     * A change with its sign, e.g. +12 or −3.5; null when there is nothing to compare.
     */
    public static function change(int|float|null $change, int $decimals = 0, string $suffix = ''): string
    {
        if ($change === null) {
            return '—';
        }

        $sign = $change > 0 ? '+' : ($change < 0 ? '−' : '');

        // Isolated left-to-right, so the sign stays before the number inside right-to-left text.
        return "\u{2066}".$sign.PersianDigits::toPersian(number_format(abs((float) $change), $decimals, '٫', '٬')).$suffix."\u{2069}";
    }

    /**
     * The change from before to after as a percentage of before, or null when before is 0.
     */
    public static function changePercent(int|float $before, int|float $after): ?float
    {
        return (float) $before === 0.0 ? null : round(($after - $before) / $before * 100, 1);
    }
}
