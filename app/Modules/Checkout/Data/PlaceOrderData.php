<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Data;

use App\Modules\Orders\Data\OfficialInvoiceData;

/**
 * The customer presses «پرداخت» (roadmap D13.4, S23): who, the coupon code they applied (if any), the total the page
 * showed them (rial), an optional note, and who the official invoice is for when they asked for one (owner, 2026-12-19).
 */
final readonly class PlaceOrderData
{
    public function __construct(
        public int $customerId,
        public ?string $couponCode,
        public int $shownTotal,
        public ?string $customerNote = null,
        public ?OfficialInvoiceData $officialInvoice = null,
    ) {}
}
