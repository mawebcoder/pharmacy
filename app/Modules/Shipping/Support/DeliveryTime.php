<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Support;

use App\Modules\Shared\Support\PersianDigits;

/**
 * How long delivery takes, told to the customer on the product page and at checkout (owner, 2026-12-25): Tehran and
 * Karaj one to three working days, every other city two to four. Cities by their Tipax id, so the villages named
 * «… (تهران)» are not Tehran.
 */
final class DeliveryTime
{
    public const int TEHRAN_CITY_ID = 1262;

    public const int KARAJ_CITY_ID = 1199;

    public static function isTehranOrKaraj(int $cityId): bool
    {
        return in_array($cityId, [self::TEHRAN_CITY_ID, self::KARAJ_CITY_ID], true);
    }

    /**
     * @return array{0: int, 1: int} the fewest and most working days
     */
    public static function workingDays(int $cityId): array
    {
        return self::isTehranOrKaraj($cityId) ? [1, 3] : [2, 4];
    }

    /**
     * Every city's delivery time but Tehran's and Karaj's, for a shopper whose city is not known yet.
     */
    public static function otherCitiesLabel(): string
    {
        return self::label(0);
    }

    /**
     * "۱ تا ۳ روز کاری".
     */
    public static function label(int $cityId): string
    {
        [$fewest, $most] = self::workingDays($cityId);

        return PersianDigits::toPersian($fewest).' تا '.PersianDigits::toPersian($most).' روز کاری';
    }
}
