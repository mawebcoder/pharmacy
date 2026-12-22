<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Actions;

use App\Modules\Shipping\Models\OrderParcel;
use Illuminate\Support\Facades\DB;

/**
 * Keeps Tipax's tracking codes on the order's parcels (owner, 2026-12-18): one code per parcel, by sequence, as staff
 * typed them on «تحویل به حمل» (owner, 2026-12-22) or as a Tipax registration answered.
 */
final readonly class SetParcelTrackingCodes
{
    /**
     * @param  list<string>  $trackingCodes
     */
    public function __invoke(int $orderId, array $trackingCodes): void
    {
        $parcels = OrderParcel::query()
            ->where(OrderParcel::COLUMN_ORDER_ID, $orderId)
            ->orderBy(OrderParcel::COLUMN_SEQUENCE)
            ->get()
            ->values();

        DB::transaction(function () use ($parcels, $trackingCodes): void {
            foreach ($parcels as $index => $parcel) {
                /** @var OrderParcel $parcel */
                $parcel->setTrackingCode($trackingCodes[$index] ?? null)->save();
            }
        });
    }
}
