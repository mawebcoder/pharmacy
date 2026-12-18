<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Support;

use App\Modules\Shared\Support\Toman;

/**
 * A supplier's cost is always below the printed (box) price (owner, 2026-12-17): a cost at or above it is a typing
 * mistake, so it is refused wherever a cost is entered (forms, the price import) and a printed price at or below a
 * saved cost is refused too. A SKU without a printed price has no limit. Money in Rial.
 */
final class PrintedPriceLimit
{
    public static function allows(int $cost, ?int $printedPrice): bool
    {
        return $printedPrice === null || $printedPrice <= 0 || $cost < $printedPrice;
    }

    public static function costMessage(int $cost, int $printedPrice): string
    {
        return 'قیمت خرید ('.Toman::format($cost).') باید کمتر از قیمت روی جعبه ('.Toman::format($printedPrice).') باشد.';
    }

    public static function printedMessage(int $printedPrice, string $providerName, int $cost): string
    {
        return 'قیمت روی جعبه ('.Toman::format($printedPrice).') باید بیشتر از قیمت خرید «'.$providerName.'» ('.Toman::format($cost).') باشد.';
    }
}
