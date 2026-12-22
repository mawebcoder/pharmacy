<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Actions;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Models\OrderParcel;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use App\Modules\Shipping\Queries\BoxStock;

/**
 * Keeps the boxes an order took out of stock in step with its parcels (owner, 2026-12-22): run after it is packed or
 * packed again, and when it is cancelled, when the boxes of parcels not yet sent (no tracking code) come back. Only
 * counted boxes move, and running it twice changes nothing.
 */
final readonly class SyncOrderBoxStock
{
    public function __construct(
        private BoxStock $stock,
    ) {}

    public function __invoke(int $orderId): void
    {
        $status = Order::query()->whereKey($orderId)->first()?->getStatus();

        if ($status === null) {
            return;
        }

        $wanted = [];

        foreach (OrderParcel::query()
            ->where(OrderParcel::COLUMN_ORDER_ID, $orderId)
            ->whereNotNull(OrderParcel::COLUMN_BOX_ID)
            ->when($status === OrderStatus::Cancelled, fn ($query) => $query->whereNotNull(OrderParcel::COLUMN_TRACKING_CODE))
            ->pluck(OrderParcel::COLUMN_BOX_ID) as $boxId) {
            $wanted[(int) $boxId] = ($wanted[(int) $boxId] ?? 0) + 1;
        }

        $taken = array_map(fn (mixed $sum): int => -(int) $sum, ShippingBoxMovement::query()
            ->where(ShippingBoxMovement::COLUMN_ORDER_ID, $orderId)
            ->groupBy(ShippingBoxMovement::COLUMN_BOX_ID)
            ->selectRaw(ShippingBoxMovement::COLUMN_BOX_ID.', SUM('.ShippingBoxMovement::COLUMN_QUANTITY.') as total')
            ->pluck('total', ShippingBoxMovement::COLUMN_BOX_ID)
            ->all());
        $counted = array_flip($this->stock->countedBoxIds());

        foreach (array_keys($taken + $wanted) as $boxId) {
            $target = isset($counted[$boxId]) ? ($wanted[$boxId] ?? 0) : ($taken[$boxId] ?? 0);
            $change = ($taken[$boxId] ?? 0) - $target;

            if ($change === 0) {
                continue;
            }

            (new ShippingBoxMovement)
                ->setBoxId($boxId)
                ->setQuantity($change)
                ->setReason($change < 0 ? BoxMovementReason::Packed : BoxMovementReason::Unpacked)
                ->setOrderId($orderId)
                ->save();
        }
    }
}
