<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Actions;

use App\Modules\Shipping\Enums\TipaxShipmentKind;
use App\Modules\Shipping\Enums\TipaxShipmentStatus;
use App\Modules\Shipping\Models\TipaxShipment;

/**
 * Keeps a shipment staff registered in Tipax's own panel (owner, 2026-12-22: Tipax only prices shipping, nothing is
 * registered through its API from here): the tracking codes they typed, under the order's or return's number, in
 * tipax_shipments like a registration, so the dashboard, the return's progress and cancelling a pickup follow it.
 */
final readonly class RecordTipaxShipment
{
    /**
     * @param  list<string>  $trackingCodes  one per parcel
     */
    public function __invoke(int $orderId, TipaxShipmentKind $kind, string $traceCode, array $trackingCodes): TipaxShipment
    {
        $shipment = TipaxShipment::query()->where(TipaxShipment::COLUMN_TRACE_CODE, $traceCode)->first()
            ?? (new TipaxShipment)->setOrderId($orderId)->setKind($kind)->setTraceCode($traceCode);

        $shipment->setStatus(TipaxShipmentStatus::Registered)
            ->setTrackingCodes(array_values(array_map(trim(...), $trackingCodes)))
            ->setFailureReason(null)
            ->setRegisteredAt(now())
            ->save();

        return $shipment;
    }
}
