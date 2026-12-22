<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Enums\OrderReturnStatus;
use App\Modules\Orders\Events\OrderReturnRegistered;
use App\Modules\Orders\Exceptions\OrderRefused;
use App\Modules\Orders\Models\OrderReturn;
use App\Modules\Shipping\Actions\RecordTipaxShipment;
use App\Modules\Shipping\Enums\TipaxParcelStage;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use Illuminate\Support\Facades\DB;

/**
 * «تأیید» on a draft return (roadmap S27): staff book the pickup from the customer to the warehouse in Tipax's own panel
 * and type its tracking codes (owner, 2026-12-22: nothing is registered through Tipax's API from here). The codes are
 * kept as the return's Tipax shipment under its number (HUT-…-R2), so «استعلام از تیپاکس» and cancelling follow it,
 * and the customer is texted the first. A return of items never sent is only approved: nothing to collect.
 */
final readonly class ApproveOrderReturn
{
    public function __construct(
        private RecordTipaxShipment $recordShipment,
        private OpenReturnRefund $openRefund,
    ) {}

    /**
     * @param  list<string>  $trackingCodes  the pickup's codes from Tipax's panel, one per parcel (none when nothing is collected)
     * @return list<string> the return's tracking codes (none when nothing is collected)
     *
     * @throws OrderRefused
     */
    public function __invoke(OrderReturn $return, ?int $adminId, array $trackingCodes = []): array
    {
        if ($return->getStatus() !== OrderReturnStatus::Draft) {
            throw OrderRefused::returnNotDraft();
        }

        if (! $return->needsPickup()) {
            // Items never sent: nothing to collect; the refund may be recorded at once.
            $return->setStatus(OrderReturnStatus::Approved)->setApprovedBy($adminId)->setApprovedAt(now())->save();
            ($this->openRefund)($return, $adminId);

            return [];
        }

        $codes = array_values(array_filter(array_map(trim(...), $trackingCodes), fn (string $code): bool => $code !== ''));

        if ($codes === []) {
            throw OrderRefused::returnTrackingCodeMissing();
        }

        DB::transaction(function () use ($return, $codes, $adminId): void {
            ($this->recordShipment)($return->getOrderId(), TipaxShipmentKind::Return, $return->getNumber(), $codes);

            $return->setStatus(OrderReturnStatus::Approved)
                ->setTrackingCodes($codes)
                ->setTipaxStage(TipaxParcelStage::AwaitingPickup)
                ->setTipaxStatus('ثبت اولیه')
                ->setApprovedBy($adminId)
                ->setApprovedAt(now())
                ->save();

            OrderReturnRegistered::dispatch($return->getOrderId(), $codes[0]);
        });

        return $codes;
    }
}
