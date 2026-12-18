<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Shared\Support\PersianNormalizer;
use Carbon\CarbonImmutable;

/**
 * Input for creating or updating a variant. Prices in rial, weight in grams, sizes in millimetres. A null SKU is
 * generated. The price goes to the SKU's price records (roadmap D3.2, owner 2026-12-17): the box price and either the
 * discount % or the selling price (the form sends both; an importer sends neither, which keeps the current discount);
 * plus the haraj and the SKU's «زودمصرف» flag with its expiry date.
 */
final readonly class ProductVariantData
{
    /**
     * Form keys of the price inputs that are not SKU columns.
     */
    public const string FIELD_DISCOUNT_PERCENT = 'discount_percent';

    public const string FIELD_SELLING_PRICE = 'selling_price';

    public function __construct(
        public string $titleFa,
        public ?string $sku,
        public ?string $barcode,
        public ?int $officialPrice,
        public ?float $harajPercent,
        public StockStatus $stockStatus,
        public ?int $weightG,
        public ?int $lengthMm,
        public ?int $widthMm,
        public ?int $heightMm,
        public bool $dimensionsVerified,
        public bool $shipSeparately,
        public bool $requiresColdChain,
        public ?int $maxPerOrder,
        public bool $isActive,
        public ?float $discountPercent = null,
        public ?int $sellingPrice = null,
        public bool $isNearExpiry = false,
        public ?CarbonImmutable $expiryDate = null,
    ) {}

    /**
     * Keys are the product_variants columns (ProductVariant::COLUMN_*).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $stock = $data[ProductVariant::COLUMN_STOCK_STATUS] ?? StockStatus::Available;

        return new self(
            titleFa: PersianNormalizer::letters(trim((string) ($data[ProductVariant::COLUMN_TITLE_FA] ?? ''))),
            sku: self::text($data[ProductVariant::COLUMN_SKU] ?? null),
            barcode: self::text($data[ProductVariant::COLUMN_BARCODE] ?? null),
            officialPrice: self::number($data[ProductVariant::COLUMN_OFFICIAL_PRICE] ?? null),
            harajPercent: blank($data[ProductVariant::COLUMN_HARAJ_PERCENT] ?? null) ? null : (float) $data[ProductVariant::COLUMN_HARAJ_PERCENT],
            stockStatus: $stock instanceof StockStatus ? $stock : StockStatus::from((string) $stock),
            weightG: self::number($data[ProductVariant::COLUMN_WEIGHT_G] ?? null),
            lengthMm: self::number($data[ProductVariant::COLUMN_LENGTH_MM] ?? null),
            widthMm: self::number($data[ProductVariant::COLUMN_WIDTH_MM] ?? null),
            heightMm: self::number($data[ProductVariant::COLUMN_HEIGHT_MM] ?? null),
            dimensionsVerified: (bool) ($data[ProductVariant::COLUMN_DIMENSIONS_VERIFIED] ?? false),
            shipSeparately: (bool) ($data[ProductVariant::COLUMN_SHIP_SEPARATELY] ?? false),
            requiresColdChain: (bool) ($data[ProductVariant::COLUMN_REQUIRES_COLD_CHAIN] ?? false),
            maxPerOrder: self::number($data[ProductVariant::COLUMN_MAX_PER_ORDER] ?? null),
            isActive: (bool) ($data[ProductVariant::COLUMN_IS_ACTIVE] ?? true),
            discountPercent: blank($data[self::FIELD_DISCOUNT_PERCENT] ?? null) ? null : (float) PersianNormalizer::digits((string) $data[self::FIELD_DISCOUNT_PERCENT]),
            sellingPrice: self::number($data[self::FIELD_SELLING_PRICE] ?? null),
            isNearExpiry: (bool) ($data[ProductVariant::COLUMN_IS_NEAR_EXPIRY] ?? false),
            expiryDate: blank($data[ProductVariant::COLUMN_EXPIRY_DATE] ?? null) ? null : CarbonImmutable::parse((string) $data[ProductVariant::COLUMN_EXPIRY_DATE]),
        );
    }

    private static function text(mixed $value): ?string
    {
        $value = trim(PersianNormalizer::digits((string) $value));

        return $value === '' ? null : $value;
    }

    private static function number(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) PersianNormalizer::digits((string) $value);
    }
}
