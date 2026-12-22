<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Data;

/**
 * What a shipping price is made of, shown to the customer under «هزینه ارسال» at checkout, on the order page and on the
 * invoice (owner, 2026-12-22: be open about it, however small): the carrier's own price, the box, packing and the trip
 * to the Tipax branch, and the store's markup when there is one. Each part is in rial and rounded up on its own, so
 * the lines add up to the price.
 */
final readonly class ShippingPriceBreakdownData
{
    public const string PACKING_LABEL = 'کارتن، بسته‌بندی و تحویل به تیپاکس';

    public const string OTHER_LABEL = 'سایر هزینه‌های ارسال';

    public function __construct(
        public string $carrierLabel,
        public int $carrier,
        public int $packing,
        public int $other = 0,
    ) {}

    public function total(): int
    {
        return $this->carrier + $this->packing + $this->other;
    }

    /**
     * The lines to show, the carrier first; parts that are zero are left out.
     *
     * @return list<array{label: string, amount: int}>
     */
    public function lines(): array
    {
        return array_values(array_filter([
            ['label' => $this->carrierLabel, 'amount' => $this->carrier],
            ['label' => self::PACKING_LABEL, 'amount' => $this->packing],
            ['label' => self::OTHER_LABEL, 'amount' => $this->other],
        ], fn (array $line): bool => $line['amount'] > 0));
    }

    /**
     * @return array{carrier_label: string, carrier: int, packing: int, other: int}
     */
    public function toArray(): array
    {
        return [
            'carrier_label' => $this->carrierLabel,
            'carrier' => $this->carrier,
            'packing' => $this->packing,
            'other' => $this->other,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $data  from toArray(), e.g. an order's shipping snapshot; null for orders placed before
     */
    public static function fromArray(?array $data): ?self
    {
        if (! is_array($data) || ! isset($data['carrier'])) {
            return null;
        }

        return new self(
            carrierLabel: (string) ($data['carrier_label'] ?? 'کرایه ارسال'),
            carrier: (int) $data['carrier'],
            packing: (int) ($data['packing'] ?? 0),
            other: (int) ($data['other'] ?? 0),
        );
    }
}
