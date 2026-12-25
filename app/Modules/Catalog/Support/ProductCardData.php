<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Support;

use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;

/**
 * What a product card shows (roadmap B9.4): the default SKU (Product::getDefaultVariant()) with its price, the
 * struck-through price and stock, and one corner badge: «زودمصرف» whenever the product is flagged (owner, 2026-11-17:
 * always, with a line saying why it is discounted), else «جدید» while an admin has the product flagged new (owner,
 * 2026-12-02: the flag, not the product's age; it turns itself off after two weeks), else none.
 * $variantId is the SKU «افزودن به سبد» adds (S21). Needs the product's active variants loaded.
 * $benefits: the product's «کاربرد» values, each a badge on one fixed-height row that ends in «…» with a tooltip when
 * they do not fit (owner, 2026-12-25). Only for cosmetics and personal care (on supplements, medicines and devices they would
 * read as health claims), without the values the list is already filtered by. Empty when the attribute values are not
 * loaded.
 * $ratingAverage and $ratingCount: the product's rating from its approved comments' stars (owner, 2026-12-26), shown in
 * the brand row; null and 0 when nobody has rated it.
 */
final readonly class ProductCardData
{
    public const string BENEFIT_ATTRIBUTE = 'benefit';

    /**
     * @param  list<string>  $benefits
     */
    public function __construct(
        public ?int $variantId,
        public ?int $price,
        public ?int $oldPrice,
        public bool $inStock,
        public ?string $badge,
        public ?string $badgeTone,
        public bool $nearExpiry = false,
        public array $benefits = [],
        public ?float $ratingAverage = null,
        public int $ratingCount = 0,
    ) {}

    /**
     * @param  list<int>  $hiddenBenefitIds  «کاربرد» value ids the list is filtered by
     */
    public static function for(Product $product, array $hiddenBenefitIds = []): self
    {
        $variants = $product->getVariants()->filter(fn (ProductVariant $variant): bool => $variant->isActive());
        $default = $product->getDefaultVariant();

        [$badge, $tone] = match (true) {
            $product->isNearExpiry() => ['زودمصرف', 'near-expiry'],
            $product->isMarkedNew() => ['جدید', 'new'],
            ($default?->discountPercent() ?? 0) > 0 => [null, 'discount'],
            default => [null, null],
        };

        return new self(
            variantId: $default?->getId(),
            price: $default?->currentPrice(),
            oldPrice: $default?->compareAtPrice(),
            inStock: $default?->isInStock() ?? false,
            badge: $badge,
            badgeTone: $tone,
            nearExpiry: $product->isNearExpiry(),
            benefits: self::benefits($product, $hiddenBenefitIds),
            ratingAverage: $product->getRatingAverage(),
            ratingCount: $product->getRatingCount(),
        );
    }

    /**
     * @param  list<int>  $hiddenBenefitIds
     * @return list<string>
     */
    private static function benefits(Product $product, array $hiddenBenefitIds): array
    {
        if (! in_array($product->getProductType(), [ProductType::Cosmetic, ProductType::PersonalCare], true) || ! $product->relationLoaded('attributeValues')) {
            return [];
        }

        return $product->getAttributeValues()
            ->filter(fn (AttributeValue $value): bool => $value->getAttributeModel()?->getCode() === self::BENEFIT_ATTRIBUTE && ! in_array($value->getId(), $hiddenBenefitIds, true))
            ->sortBy(fn (AttributeValue $value): int => $value->getSort())
            ->map(fn (AttributeValue $value): string => $value->getValueFa())
            ->values()
            ->all();
    }
}
