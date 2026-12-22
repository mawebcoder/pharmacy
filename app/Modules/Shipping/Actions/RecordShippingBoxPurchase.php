<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Actions;

use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use App\Modules\Shipping\Models\ShippingBoxPurchase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records a box purchase («خرید کارتن», owner 2026-12-22) and adds its boxes to stock. Its unit price becomes the box's
 * price at checkout when it is the latest purchase. Purchases are never edited or deleted.
 */
final readonly class RecordShippingBoxPurchase
{
    #[\NoDiscard]
    public function __invoke(int $boxId, int $quantity, int $unitPrice, Carbon $purchasedOn, ?string $supplier = null, ?string $note = null, ?int $adminId = null): ShippingBoxPurchase
    {
        return DB::transaction(function () use ($boxId, $quantity, $unitPrice, $purchasedOn, $supplier, $note, $adminId): ShippingBoxPurchase {
            $purchase = (new ShippingBoxPurchase)
                ->setBoxId($boxId)
                ->setQuantity($quantity)
                ->setUnitPrice($unitPrice)
                ->setPurchasedOn($purchasedOn)
                ->setSupplier(self::clean($supplier))
                ->setNote(self::clean($note))
                ->setCreatedBy($adminId);
            $purchase->save();

            (new ShippingBoxMovement)
                ->setBoxId($boxId)
                ->setQuantity($quantity)
                ->setReason(BoxMovementReason::Purchase)
                ->setPurchaseId($purchase->getId())
                ->setCreatedBy($adminId)
                ->save();

            return $purchase;
        });
    }

    private static function clean(?string $text): ?string
    {
        $text = trim(strip_tags((string) $text));

        return $text === '' ? null : $text;
    }
}
