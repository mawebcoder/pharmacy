<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Queries;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Queries\ShippedOrderFacts;
use App\Modules\Shipping\Enums\TipaxParcelStage;
use App\Modules\Shipping\Enums\TipaxPriceUnit;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use App\Modules\Shipping\Enums\TipaxShipmentStatus;
use App\Modules\Shipping\Exceptions\TipaxRequestFailed;
use App\Modules\Shipping\Models\TipaxShipment;
use App\Modules\Shipping\Tipax\TipaxClient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Tipax on the admin dashboard (owner, 2026-12-12): the parcels still out (sent orders not yet delivered, and returns),
 * each with its order, where Tipax says it is and whether it is stuck; the account's wallet, balance, latest documents
 * and what the parcels out cost against what customers paid; Tipax's support tickets, the parcels it is ready to
 * collect and the orders that do not match between Tipax and the site. Tipax is asked at most every ten minutes, and
 * again at once with «به‌روزرسانی از تیپاکس». Each part stands alone: a call that fails leaves its part null.
 *
 * @phpstan-type Parcel array{id: int, order_id: int, order_number: string, order_tracking_code: string|null, kind: string, trace_code: string, tracking_codes: list<string>, stage: string|null, status: string|null, is_stuck: bool, registered_at: string|null}
 * @phpstan-type Document array{id: int, date: string|null, description: string, debt: int, credit: int}
 * @phpstan-type Ticket array{id: int, date: string|null, subject: string, department: string|null, priority: string|null, status: string|null}
 * @phpstan-type Mismatch array{trace_code: string, order_id: int|null, side: string, tipax_status: string|null}
 */
final readonly class TipaxDashboard
{
    public const string PARCELS_CACHE_KEY = 'shipping:tipax:dashboard:parcels';

    public const string ACCOUNT_CACHE_KEY = 'shipping:tipax:dashboard:account';

    public const string SERVICE_CACHE_KEY = 'shipping:tipax:dashboard:service';

    /**
     * Registrations older than this many days are not listed or compared.
     */
    public const int DAYS = 60;

    /**
     * A mismatch younger than this many hours is not shown: Tipax may still be processing the registration.
     */
    private const int MISMATCH_GRACE_HOURS = 2;

    private const int DOCUMENTS = 10;

    private const int TICKETS = 10;

    private const int ORDER_PAGES = 5;

    private const int ORDERS_PER_PAGE = 100;

    public function __construct(
        private TipaxClient $tipax,
        private ShippedOrderFacts $orderFacts,
        private TipaxPriceUnit $priceUnit,
        private int $stuckPickupDays,
        private int $stuckTransitDays,
    ) {}

    /**
     * Registrations still out, newest first; a parcel Tipax has delivered or that failed before pickup is left out.
     * `stage` is null when Tipax did not answer.
     *
     * @return array{parcels: list<Parcel>, failed_registrations: int, tracked: bool, checked_at: string}
     */
    public function parcels(): array
    {
        /** @var array{parcels: list<Parcel>, failed_registrations: int, tracked: bool, checked_at: string} */
        return Cache::remember(self::PARCELS_CACHE_KEY, now()->addMinutes(10), fn (): array => $this->askParcels());
    }

    /**
     * The account's wallet and balance (rial), its latest documents, and what the parcels sent to customers and still
     * out cost at Tipax against the shipping those customers paid (rial).
     *
     * @return array{wallet: int|null, remain: int|null, documents: list<Document>|null, out_cost: int|null, out_charged: int, checked_at: string}
     */
    public function account(): array
    {
        /** @var array{wallet: int|null, remain: int|null, documents: list<Document>|null, out_cost: int|null, out_charged: int, checked_at: string} */
        return Cache::remember(self::ACCOUNT_CACHE_KEY, now()->addMinutes(10), function (): array {
            $outbound = array_values(array_filter($this->parcels()['parcels'], fn (array $parcel): bool => $parcel['kind'] === TipaxShipmentKind::Outbound->value));
            $codes = array_merge(...array_column($outbound, 'tracking_codes'));

            return [
                'wallet' => $this->amount(fn (): float => $this->tipax->walletBalance()),
                'remain' => $this->amount(fn (): float => $this->tipax->accountRemain()),
                'documents' => $this->documents(),
                'out_cost' => $codes === [] ? 0 : $this->attempt(fn (): int => TipaxPriceUnit::Toman->toRial($this->tipax->sumTotalAmountToman($codes))),
                'out_charged' => $this->orderFacts->shippingCharged(array_values(array_unique(array_column($outbound, 'order_id')))),
                'checked_at' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * Tipax's support tickets, the parcels it is ready to collect, and the registrations that are on one side only.
     *
     * @return array{tickets: list<Ticket>|null, ready_for_pickup: int|null, mismatches: list<Mismatch>|null, checked_at: string}
     */
    public function service(): array
    {
        /** @var array{tickets: list<Ticket>|null, ready_for_pickup: int|null, mismatches: list<Mismatch>|null, checked_at: string} */
        return Cache::remember(self::SERVICE_CACHE_KEY, now()->addMinutes(10), fn (): array => [
            'tickets' => $this->attempt(fn (): array => $this->tickets()),
            'ready_for_pickup' => $this->attempt(function (): int {
                $customerId = $this->tipax->account()['customer_id'];

                return $customerId === null ? 0 : count($this->tipax->readyForPickup($customerId));
            }),
            'mismatches' => $this->attempt(fn (): array => $this->mismatches()),
            'checked_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * A parcel's cost at Tipax broken down (rial), for «جزئیات هزینه»; asked each time it is opened.
     *
     * @return array<string, int>
     *
     * @throws TipaxRequestFailed
     */
    public function priceDetail(string $trackingCode): array
    {
        $detail = $this->tipax->priceDetail($trackingCode);
        $lines = [
            'shippingCost' => 'هزینه حمل',
            'packageService' => 'بسته‌بندی',
            'specialService' => 'خدمات ویژه',
            'compensationService' => 'غرامت (بیمه)',
            'pickupPrice' => 'جمع‌آوری',
            'deliveryPrice' => 'توزیع',
            'tax' => 'مالیات',
            'discountAmount' => 'تخفیف',
            'finalAmount' => 'مبلغ نهایی',
        ];
        $amounts = [];

        foreach ($lines as $key => $label) {
            if (is_numeric($detail[$key] ?? null) && ((float) $detail[$key] !== 0.0 || $key === 'finalAmount')) {
                $amounts[$label] = $this->priceUnit->toRial((float) $detail[$key]);
            }
        }

        return $amounts;
    }

    /**
     * The Tipax wallet in rial, asked now (the daily low-wallet check).
     *
     * @throws TipaxRequestFailed
     */
    public function walletNow(): int
    {
        return $this->priceUnit->toRial($this->tipax->walletBalance());
    }

    public function forget(): void
    {
        Cache::forget(self::PARCELS_CACHE_KEY);
        Cache::forget(self::ACCOUNT_CACHE_KEY);
        Cache::forget(self::SERVICE_CACHE_KEY);
    }

    /**
     * @return array{parcels: list<Parcel>, failed_registrations: int, tracked: bool, checked_at: string}
     */
    private function askParcels(): array
    {
        $shipments = $this->recentShipments();
        $orders = $this->orderFacts->for(array_values($shipments->map(fn (TipaxShipment $shipment): int => $shipment->getOrderId())->unique()->all()));
        $shipments = $shipments->filter(function (TipaxShipment $shipment) use ($orders): bool {
            $order = $orders[$shipment->getOrderId()] ?? null;

            return $order !== null && ($shipment->getKind() === TipaxShipmentKind::Return
                || ! in_array($order['status'], [OrderStatus::Delivered, OrderStatus::Cancelled], true));
        });

        $codes = $shipments->flatMap(fn (TipaxShipment $shipment): array => $shipment->getTrackingCodes())->unique()->values()->all();
        $tracked = true;
        $answers = [];

        try {
            foreach (array_chunk($codes, 100) as $chunk) {
                $answers += $this->tipax->trackByCodes($chunk);
            }
        } catch (TipaxRequestFailed) {
            $tracked = false;
        }

        $parcels = [];

        foreach ($shipments as $shipment) {
            $stages = [];
            $titles = [];

            foreach ($shipment->getTrackingCodes() as $code) {
                $stages[] = TipaxParcelStage::fromStatusId($answers[$code]['status_id'] ?? null);
                $titles[] = $answers[$code]['status'] ?? 'ثبت اولیه';
            }

            $stage = $tracked ? TipaxParcelStage::combined($stages) : null;

            if (in_array($stage, [TipaxParcelStage::Delivered, TipaxParcelStage::Failed], true)) {
                continue;
            }

            $order = $orders[$shipment->getOrderId()];
            $parcels[] = [
                'id' => (int) $shipment->getKey(),
                'order_id' => $shipment->getOrderId(),
                'order_number' => $order['number'],
                'order_tracking_code' => $order['tracking_code'],
                'kind' => $shipment->getKind()->value,
                'trace_code' => (string) $shipment->getTraceCode(),
                'tracking_codes' => $shipment->getTrackingCodes(),
                'stage' => $stage?->value,
                'status' => $tracked ? implode('، ', array_values(array_unique($titles))) : null,
                'is_stuck' => $this->isStuck($stage, $shipment->getRegisteredAt()),
                'registered_at' => $shipment->getRegisteredAt()?->toIso8601String(),
            ];
        }

        return [
            'parcels' => $parcels,
            'failed_registrations' => TipaxShipment::query()
                ->where(TipaxShipment::COLUMN_STATUS, TipaxShipmentStatus::Failed)
                ->where(TipaxShipment::UPDATED_AT, '>=', now()->subDays(7))
                ->count(),
            'tracked' => $tracked,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Waiting for pickup, or on the way, longer than allowed (from its registration).
     */
    private function isStuck(?TipaxParcelStage $stage, ?Carbon $registeredAt): bool
    {
        $days = match ($stage) {
            TipaxParcelStage::AwaitingPickup => $this->stuckPickupDays,
            TipaxParcelStage::PickedUp => $this->stuckTransitDays,
            default => null,
        };

        return $days !== null && $registeredAt !== null && $registeredAt->isBefore(now()->subDays($days));
    }

    /**
     * @return Collection<int, TipaxShipment>
     */
    private function recentShipments(): Collection
    {
        return TipaxShipment::query()
            ->whereIn(TipaxShipment::COLUMN_STATUS, [TipaxShipmentStatus::Registered, TipaxShipmentStatus::Confirmed])
            ->where(TipaxShipment::COLUMN_REGISTERED_AT, '>=', now()->subDays(self::DAYS))
            ->latest(TipaxShipment::COLUMN_REGISTERED_AT)
            ->get();
    }

    /**
     * Orders Tipax has that the site did not register (or registered as failed or cancelled), and registrations the
     * site holds that Tipax does not list, both within DAYS and older than the grace hours.
     *
     * @return list<Mismatch>
     *
     * @throws TipaxRequestFailed
     */
    private function mismatches(): array
    {
        $since = now()->subDays(self::DAYS);
        $tipaxOrders = [];

        for ($page = 1; $page <= self::ORDER_PAGES; $page++) {
            $rows = $this->tipax->orders($since, $page, self::ORDERS_PER_PAGE);

            foreach ($rows as $row) {
                if (is_string($row['traceCode'] ?? null) && $row['traceCode'] !== '' && ($row['isActive'] ?? true) !== false) {
                    $tipaxOrders[$row['traceCode']] = is_string($row['orderStatus'] ?? null) ? $row['orderStatus'] : null;
                }
            }

            if (count($rows) < self::ORDERS_PER_PAGE) {
                break;
            }
        }

        $graceUntil = now()->subHours(self::MISMATCH_GRACE_HOURS);
        $ours = $this->recentShipments()->filter(fn (TipaxShipment $shipment): bool => $shipment->getTraceCode() !== null);
        $ourCodes = $ours->mapWithKeys(fn (TipaxShipment $shipment): array => [(string) $shipment->getTraceCode() => $shipment->getOrderId()])->all();
        $mismatches = [];

        foreach ($tipaxOrders as $traceCode => $status) {
            if (! array_key_exists($traceCode, $ourCodes)) {
                $mismatches[] = ['trace_code' => $traceCode, 'order_id' => $this->orderFacts->idByNumber((string) preg_replace('/-R\d+$/', '', $traceCode)), 'side' => 'tipax_only', 'tipax_status' => $status];
            }
        }

        // Shipments typed from Tipax's panel (owner, 2026-12-22) are not under our trace code there: never «site only».
        foreach ($ours as $shipment) {
            if ($shipment->isRegisteredThroughApi() && ! array_key_exists((string) $shipment->getTraceCode(), $tipaxOrders) && $shipment->getRegisteredAt()?->isBefore($graceUntil)) {
                $mismatches[] = ['trace_code' => (string) $shipment->getTraceCode(), 'order_id' => $shipment->getOrderId(), 'side' => 'site_only', 'tipax_status' => null];
            }
        }

        return $mismatches;
    }

    /**
     * @return list<Ticket>
     *
     * @throws TipaxRequestFailed
     */
    private function tickets(): array
    {
        return array_map(fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'date' => is_string($row['createdOnJalali'] ?? null) ? $row['createdOnJalali'] : null,
            'subject' => trim((string) ($row['subject'] ?? '')),
            'department' => is_string($row['department'] ?? null) ? $row['department'] : null,
            'priority' => is_string($row['priority'] ?? null) ? $row['priority'] : null,
            'status' => is_string($row['statusName'] ?? null) ? $row['statusName'] : null,
        ], array_slice($this->tipax->tickets(self::TICKETS), 0, self::TICKETS));
    }

    /**
     * @param  callable(): float  $ask
     */
    private function amount(callable $ask): ?int
    {
        return $this->attempt(fn (): int => $this->priceUnit->toRial($ask()));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $ask
     * @return T|null
     */
    private function attempt(callable $ask): mixed
    {
        try {
            return $ask();
        } catch (TipaxRequestFailed) {
            return null;
        }
    }

    /**
     * @return list<Document>|null
     */
    private function documents(): ?array
    {
        return $this->attempt(fn (): array => array_map(fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'date' => is_string($row['insertDate'] ?? null) ? $row['insertDate'] : null,
            'description' => trim((string) ($row['description'] ?? $row['userDesc'] ?? '')),
            'debt' => $this->priceUnit->toRial((float) ($row['debt'] ?? 0)),
            'credit' => $this->priceUnit->toRial((float) ($row['credit'] ?? 0)),
        ], array_slice($this->tipax->financialDocuments(self::DOCUMENTS), 0, self::DOCUMENTS)));
    }
}
