<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Queries;

use App\Modules\Shipping\Data\BoxSpec;
use App\Modules\Shipping\Models\ShippingBox;

/**
 * The active boxes, for the packer (roadmap S31), each with its latest purchase price. A counted box with nothing in
 * stock is left out, so the packer takes the next size we have (owner, 2026-12-22).
 */
final readonly class ActiveBoxes
{
    public function __construct(
        private BoxStock $stock,
    ) {}

    /**
     * @param  int|null  $forOrderId  when repacking an order, the boxes it already holds count as in stock
     * @return list<BoxSpec>
     */
    public function specs(?int $forOrderId = null): array
    {
        $levels = $this->stock->levels($forOrderId);
        $prices = $this->stock->latestPrices();

        return array_values(ShippingBox::query()
            ->active()
            ->orderBy(ShippingBox::COLUMN_SORT)
            ->get()
            ->reject(fn (ShippingBox $box): bool => array_key_exists($box->getId(), $levels) && $levels[$box->getId()] <= 0)
            ->map(fn (ShippingBox $box): BoxSpec => new BoxSpec(
                id: $box->getId(),
                name: $box->getName(),
                lengthCm: $box->getLengthCm(),
                widthCm: $box->getWidthCm(),
                heightCm: $box->getHeightCm(),
                emptyWeightG: $box->getEmptyWeightG(),
                maxWeightG: $box->getMaxWeightG(),
                tipaxSize: $box->getTipaxSize(),
                latestPrice: $prices[$box->getId()] ?? 0,
            ))
            ->all());
    }
}
