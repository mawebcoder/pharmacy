<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Queries;

use App\Modules\Shipping\Data\ParcelStatusData;
use App\Modules\Shipping\Exceptions\ParcelCheckTooSoon;
use App\Modules\Shipping\Exceptions\TipaxRequestFailed;
use App\Modules\Shipping\Models\ParcelTracking;
use App\Modules\Shipping\Tipax\TipaxClient;

/**
 * An order's parcel status for its page (roadmap S37, owner 2026-11-19): Tipax's BriefTracking, asked at most once an
 * hour per parcel. Within the hour, or when Tipax fails, the last answer is shown; refreshing the page never asks again.
 * A failed ask also waits the hour, so a Tipax outage is not hammered. An order in several boxes has one code, and one
 * saved answer, per box (owner, 2026-12-18).
 */
final readonly class ParcelTrackingStatus
{
    public function __construct(
        private TipaxClient $tipax,
        private int $refreshMinutes,
    ) {}

    public function for(int $orderId, string $trackingCode): ?ParcelStatusData
    {
        $tracking = $this->tracking($orderId, $trackingCode);
        $isFresh = $tracking instanceof ParcelTracking && $tracking->getCheckedAt()->isAfter(now()->subMinutes($this->refreshMinutes));

        if (! $isFresh && $this->tipax->isConfigured()) {
            $tracking = $this->refresh($tracking ?? (new ParcelTracking)->setOrderId($orderId)->setTrackingCode($trackingCode));
        }

        if (! $tracking instanceof ParcelTracking || $tracking->getData() === null) {
            return null;
        }

        return ParcelStatusData::fromTipax($tracking->getData(), $tracking->getSyncedAt());
    }

    /**
     * Every parcel of an order, in the order of its codes, as for() gives each.
     *
     * @param  list<string>  $trackingCodes
     * @return list<array{tracking_code: string, parcel: ParcelStatusData|null}>
     */
    public function forAll(int $orderId, array $trackingCodes): array
    {
        return array_map(fn (string $code): array => ['tracking_code' => $code, 'parcel' => $this->for($orderId, $code)], $trackingCodes);
    }

    /**
     * Every parcel of an order with its last saved answer, without asking Tipax.
     *
     * @param  list<string>  $trackingCodes
     * @return list<array{tracking_code: string, parcel: ParcelStatusData|null}>
     */
    public function savedAll(int $orderId, array $trackingCodes): array
    {
        return array_map(fn (string $code): array => ['tracking_code' => $code, 'parcel' => $this->saved($orderId, $code)], $trackingCodes);
    }

    /**
     * The last answer Tipax gave for this code, without asking again: «وضعیت مرسوله» on the admin order page once the
     * order is no longer on its way (owner, 2026-12-13).
     */
    public function saved(int $orderId, string $trackingCode): ?ParcelStatusData
    {
        $tracking = $this->tracking($orderId, $trackingCode);

        if (! $tracking instanceof ParcelTracking || $tracking->getData() === null) {
            return null;
        }

        return ParcelStatusData::fromTipax($tracking->getData(), $tracking->getSyncedAt());
    }

    /**
     * The last answers for several orders at once, keyed by order id, one per parcel with the code it was asked for:
     * «نتیجه استعلام» in «مرسوله‌های تیپاکس در راه» (owner, 2026-12-13). Never asks Tipax.
     *
     * @param  list<int>  $orderIds
     * @return array<int, list<array{tracking_code: string, parcel: ParcelStatusData}>>
     */
    public function savedForOrders(array $orderIds): array
    {
        $answers = [];

        $trackings = ParcelTracking::query()
            ->whereIn(ParcelTracking::COLUMN_ORDER_ID, $orderIds)
            ->whereNotNull(ParcelTracking::COLUMN_DATA)
            ->orderBy(ParcelTracking::COLUMN_ID)
            ->get();

        foreach ($trackings as $tracking) {
            $answers[$tracking->getOrderId()][] = [
                'tracking_code' => $tracking->getTrackingCode(),
                'parcel' => ParcelStatusData::fromTipax((array) $tracking->getData(), $tracking->getSyncedAt()),
            ];
        }

        return $answers;
    }

    /**
     * «استعلام از سرویس ارسال» on the customer's order page (owner, 2026-11-19): asks now, but only an hour after the
     * last successful answer; after a failed ask the customer may try again at once.
     *
     * @throws ParcelCheckTooSoon within the hour after a successful answer
     * @throws TipaxRequestFailed when the carrier does not answer or refuses
     */
    public function checkIfDue(int $orderId, string $trackingCode): ParcelStatusData
    {
        $tracking = $this->tracking($orderId, $trackingCode);
        $syncedAt = $tracking?->getSyncedAt();

        if ($syncedAt !== null && $syncedAt->isAfter(now()->subMinutes($this->refreshMinutes))) {
            throw new ParcelCheckTooSoon(max(1, (int) ceil(now()->diffInMinutes($syncedAt->copy()->addMinutes($this->refreshMinutes)))));
        }

        try {
            return $this->checkNow($orderId, $trackingCode);
        } catch (TipaxRequestFailed $failed) {
            // Remember the attempt; the last answer, if any, stays on the page.
            $tracking?->setCheckedAt(now())->save();

            throw $failed;
        }
    }

    /**
     * «استعلام از تیپاکس» on the admin order page (owner, 2026-11-19): asks Tipax now, whatever the hour, and keeps the
     * answer for the customer's page too.
     *
     * @throws TipaxRequestFailed with Tipax's reason when it does not answer or refuses
     */
    public function checkNow(int $orderId, string $trackingCode): ParcelStatusData
    {
        $tracking = $this->tracking($orderId, $trackingCode) ?? (new ParcelTracking)->setOrderId($orderId)->setTrackingCode($trackingCode);
        $answer = $this->tipax->briefTracking($trackingCode);
        $tracking->setData($answer)
            ->setStatus(is_string($answer['contractStatusName'] ?? null) ? $answer['contractStatusName'] : null)
            ->setSyncedAt(now())
            ->setCheckedAt(now())
            ->save();

        return ParcelStatusData::fromTipax($answer, $tracking->getSyncedAt());
    }

    private function tracking(int $orderId, string $trackingCode): ?ParcelTracking
    {
        return ParcelTracking::query()
            ->where(ParcelTracking::COLUMN_ORDER_ID, $orderId)
            ->where(ParcelTracking::COLUMN_TRACKING_CODE, $trackingCode)
            ->first();
    }

    private function refresh(ParcelTracking $tracking): ParcelTracking
    {
        try {
            $answer = $this->tipax->briefTracking($tracking->getTrackingCode());
            $tracking->setData($answer)
                ->setStatus(is_string($answer['contractStatusName'] ?? null) ? $answer['contractStatusName'] : null)
                ->setSyncedAt(now());
        } catch (TipaxRequestFailed) {
            // Keep the last answer; it is shown with its time.
        }

        $tracking->setCheckedAt(now())->save();

        return $tracking;
    }
}
