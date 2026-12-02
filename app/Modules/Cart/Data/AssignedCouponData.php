<?php

declare(strict_types=1);

namespace App\Modules\Cart\Data;

use App\Modules\Cart\Enums\CouponType;
use Illuminate\Support\Carbon;

/**
 * A coupon assigned to a customer, valid and not yet used by them, for checkout to offer (owner, 2026-12-02).
 * Money in rial; a percent coupon's value is 1–100.
 */
final readonly class AssignedCouponData
{
    public function __construct(
        public string $code,
        public CouponType $type,
        public int $value,
        public ?int $maxDiscount,
        public int $minOrderAmount,
        public ?Carbon $endsAt,
    ) {}
}
