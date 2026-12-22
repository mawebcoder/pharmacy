<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Actions;

use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use Illuminate\Support\Facades\DB;

/**
 * «اصلاح موجودی» (owner, 2026-12-22): sets a box's stock to what was counted on the shelf, logging the difference. It
 * also starts counting a box that has no purchase yet, e.g. the boxes we already had.
 */
final readonly class CountShippingBoxStock
{
    #[\NoDiscard]
    public function __invoke(int $boxId, int $counted, ?string $note = null, ?int $adminId = null): ShippingBoxMovement
    {
        return DB::transaction(function () use ($boxId, $counted, $note, $adminId): ShippingBoxMovement {
            $current = (int) ShippingBoxMovement::query()
                ->where(ShippingBoxMovement::COLUMN_BOX_ID, $boxId)
                ->lockForUpdate()
                ->sum(ShippingBoxMovement::COLUMN_QUANTITY);
            $note = trim(strip_tags((string) $note));

            $movement = (new ShippingBoxMovement)
                ->setBoxId($boxId)
                ->setQuantity($counted - $current)
                ->setReason(BoxMovementReason::Count)
                ->setNote($note === '' ? null : $note)
                ->setCreatedBy($adminId);
            $movement->save();

            return $movement;
        });
    }
}
