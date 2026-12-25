<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

/**
 * Gross margin as the marketing tools show it (owner, 2026-12-26): a whole percent of the selling price and a band,
 * never the cost in toman, the supplier or the commission. Null when the cost is unknown.
 *
 * Example: sold for 1,000,000 rial, cost 780,000 → 22 %, band "20-30".
 */
final class MarginBand
{
    /**
     * @param  int  $revenue  what was charged, in rial, for the units whose cost is known
     * @param  int  $cost  their cost, in rial
     */
    public static function percent(int $revenue, int $cost): ?int
    {
        if ($revenue <= 0 || $cost <= 0) {
            return null;
        }

        return (int) round(($revenue - $cost) / $revenue * 100);
    }

    public static function band(?int $percent): ?string
    {
        return match (true) {
            $percent === null => null,
            $percent < 0 => 'loss',
            $percent < 10 => '0-10',
            $percent < 20 => '10-20',
            $percent < 30 => '20-30',
            default => '30+',
        };
    }
}
