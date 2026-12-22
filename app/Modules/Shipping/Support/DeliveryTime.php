<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Support;

use App\Modules\Shared\Support\PersianDigits;

/**
 * How long delivery takes, told to the customer at checkout (owner, 2026-12-22): Tehran and Karaj two to three working
 * days, every other city three to four. Cities by their Tipax id, so the villages named «… (تهران)» are not Tehran.
 */
final class DeliveryTime
{
    public const int TEHRAN_CITY_ID = 1262;

    public const int KARAJ_CITY_ID = 1199;

    /**
     * @return array{0: int, 1: int} the fewest and most working days
     */
    public static function workingDays(int $cityId): array
    {
        return in_array($cityId, [self::TEHRAN_CITY_ID, self::KARAJ_CITY_ID], true) ? [2, 3] : [3, 4];
    }

    /**
     * "۲ تا ۳ روز کاری".
     */
    public static function label(int $cityId): string
    {
        [$fewest, $most] = self::workingDays($cityId);

        return PersianDigits::toPersian($fewest).' تا '.PersianDigits::toPersian($most).' روز کاری';
    }
}
