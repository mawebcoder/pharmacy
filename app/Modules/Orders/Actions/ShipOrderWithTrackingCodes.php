<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Exceptions\OrderRefused;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Actions\RecordTipaxShipment;
use App\Modules\Shipping\Actions\SetParcelTrackingCodes;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use Illuminate\Support\Facades\DB;

/**
 * «تحویل به حمل» with the tracking codes staff copy from Tipax's panel (owner, 2026-12-22: Tipax only prices shipping,
 * the order is not registered with it from here): each packed box keeps its own code, by sequence, the codes are kept
 * as the order's Tipax shipment, and the order shows the first, then goes on its way (the customer's SMS follows). A
 * refusal leaves the order and its boxes as they were.
 */
final readonly class ShipOrderWithTrackingCodes
{
    public function __construct(
        private SetParcelTrackingCodes $setParcelTrackingCodes,
        private RecordTipaxShipment $recordShipment,
        private SendOrderOnItsWay $sendOnItsWay,
    ) {}

    /**
     * @param  list<string>  $trackingCodes  one per box, by sequence; one for an order with no packed boxes
     *
     * @throws OrderRefused
     */
    public function __invoke(Order $order, array $trackingCodes, int $adminId): void
    {
        $codes = array_values(array_map(trim(...), $trackingCodes));

        DB::transaction(function () use ($order, $codes, $adminId): void {
            ($this->setParcelTrackingCodes)($order->getId(), $codes);
            ($this->sendOnItsWay)($order, $codes[0] ?? '', $adminId);
            ($this->recordShipment)($order->getId(), TipaxShipmentKind::Outbound, (string) $order->getNumber(), $codes);
        });
    }
}
