<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Data;

/**
 * A SKU's current price record (roadmap D3.2) as an order item copies it at checkout (D3.4 «Price snapshot»): the
 * compare-at (box) price, and the list and haraj prices. Money in rial.
 */
final readonly class PriceRecordData
{
    public function __construct(
        public int $variantPriceId,
        public ?int $officialPrice,
        public int $listPrice,
        public ?int $salePrice,
    ) {}
}
