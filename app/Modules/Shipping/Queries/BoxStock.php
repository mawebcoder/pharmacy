<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Queries;

use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use App\Modules\Shipping\Models\ShippingBoxPurchase;

/**
 * Box stock and prices («گردش کارتن», owner 2026-12-22): a box is counted from its first purchase or count, and its
 * stock is the sum of its log rows. Its price is the unit price of its latest purchase (by date, then entry).
 */
final readonly class BoxStock
{
    /**
     * @return list<int> the boxes whose stock is counted
     */
    public function countedBoxIds(): array
    {
        return array_values(array_map(intval(...), ShippingBoxMovement::query()
            ->whereIn(ShippingBoxMovement::COLUMN_REASON, array_map(fn (BoxMovementReason $reason): string => $reason->value, array_filter(BoxMovementReason::cases(), fn (BoxMovementReason $reason): bool => $reason->startsTracking())))
            ->distinct()
            ->pluck(ShippingBoxMovement::COLUMN_BOX_ID)
            ->all()));
    }

    /**
     * Stock of each counted box, with an order's own boxes counted back in when given (so repacking it can reuse them).
     *
     * @return array<int, int> box id => stock, possibly below zero
     */
    public function levels(?int $creditOrderId = null): array
    {
        $boxIds = $this->countedBoxIds();

        if ($boxIds === []) {
            return [];
        }

        $levels = array_fill_keys($boxIds, 0);
        $sums = ShippingBoxMovement::query()
            ->whereIn(ShippingBoxMovement::COLUMN_BOX_ID, $boxIds)
            ->when($creditOrderId !== null, fn ($query) => $query->where(fn ($inner) => $inner
                ->whereNull(ShippingBoxMovement::COLUMN_ORDER_ID)
                ->orWhere(ShippingBoxMovement::COLUMN_ORDER_ID, '!=', $creditOrderId)))
            ->groupBy(ShippingBoxMovement::COLUMN_BOX_ID)
            ->selectRaw(ShippingBoxMovement::COLUMN_BOX_ID.', SUM('.ShippingBoxMovement::COLUMN_QUANTITY.') as stock')
            ->pluck('stock', ShippingBoxMovement::COLUMN_BOX_ID);

        foreach ($sums as $boxId => $stock) {
            $levels[(int) $boxId] = (int) $stock;
        }

        return $levels;
    }

    /**
     * @return array<int, int> box id => unit price (rial) of its latest purchase; boxes never bought are left out
     */
    public function latestPrices(): array
    {
        $prices = [];

        foreach (ShippingBoxPurchase::query()
            ->orderBy(ShippingBoxPurchase::COLUMN_PURCHASED_ON)
            ->orderBy(ShippingBoxPurchase::COLUMN_ID)
            ->get([ShippingBoxPurchase::COLUMN_BOX_ID, ShippingBoxPurchase::COLUMN_UNIT_PRICE]) as $purchase) {
            $prices[$purchase->getBoxId()] = $purchase->getUnitPrice();
        }

        return $prices;
    }
}
