<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Exceptions;

use App\Modules\Shared\Support\Toman;
use RuntimeException;

/**
 * A SKU price input that breaks a pricing rule (roadmap D3.2, owner 2026-12-17); the message is shown to the admin.
 */
final class PriceRefused extends RuntimeException
{
    public static function boxPriceRequired(): self
    {
        return new self('برای تخفیف یا قیمت فروش، اول قیمت روی جعبه را وارد کنید.');
    }

    public static function sellingAboveBox(int $sellingPrice, int $officialPrice): self
    {
        return new self('قیمت فروش ('.Toman::format($sellingPrice).') نمی‌تواند بیشتر از قیمت روی جعبه ('.Toman::format($officialPrice).') باشد.');
    }

    public static function discountOutOfRange(): self
    {
        return new self('تخفیف روی جعبه باید بین ۰ و ۹۹ درصد باشد.');
    }
}
