<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Data;

/**
 * The result of pricing one SKU (roadmap D3.2): what a new price record would hold (the discount is generated from
 * the compare-at and selling prices). Money in Rial.
 */
final readonly class CalculatedPrice
{
    /**
     * @param  list<string>  $flags  VariantPrice::FLAG_*
     */
    public function __construct(
        public ?int $compareAtPrice,
        public int $price,
        public ?int $salePrice,
        public array $flags,
    ) {}
}
