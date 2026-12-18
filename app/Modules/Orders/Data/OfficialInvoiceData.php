<?php

declare(strict_types=1);

namespace App\Modules\Orders\Data;

use App\Modules\Shared\Support\PersianDigits;

/**
 * Who an official invoice is made out to (owner, 2026-12-19): asked for at checkout by companies, organisations and
 * pharmacies; staff print it, stamp it and send it with the parcel. Digits are kept Latin.
 */
final readonly class OfficialInvoiceData
{
    public function __construct(
        public string $legalName,
        public string $nationalId,
        public ?string $economicCode,
        public ?string $phone,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $optional = fn (string $key): ?string => ($value = self::digits($data[$key] ?? null)) === '' ? null : $value;

        return new self(
            legalName: trim((string) ($data['legal_name'] ?? '')),
            nationalId: self::digits($data['national_id'] ?? null),
            economicCode: $optional('economic_code'),
            phone: $optional('phone'),
        );
    }

    /**
     * @return array{legal_name: string, national_id: string, economic_code: string|null, phone: string|null}
     */
    public function toArray(): array
    {
        return [
            'legal_name' => $this->legalName,
            'national_id' => $this->nationalId,
            'economic_code' => $this->economicCode,
            'phone' => $this->phone,
        ];
    }

    private static function digits(mixed $value): string
    {
        return trim(PersianDigits::toLatin(is_scalar($value) ? (string) $value : ''));
    }
}
