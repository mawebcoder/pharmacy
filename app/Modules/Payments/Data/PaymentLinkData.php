<?php

declare(strict_types=1);

namespace App\Modules\Payments\Data;

/**
 * A gateway's answer to a payment request: its reference (authority), where to send the customer and, for gateways
 * that take one (Zibal), the invoice number the attempt was opened with.
 */
final readonly class PaymentLinkData
{
    public function __construct(
        public string $authority,
        public string $url,
        public ?string $invoiceNumber = null,
    ) {}
}
