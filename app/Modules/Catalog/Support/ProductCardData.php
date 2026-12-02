<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Support;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;

/**
 * What a product card shows (roadmap B9.4): the default SKU (Product::getDefaultVariant()) with its price, the
 * struck-through price and stock, and one corner badge: «زودمصرف» whenever the product is flagged (owner, 2026-11-17:
 * always, with a line saying why it is discounted), else «جدید» while an admin has the product flagged new (owner,
 * 2026-12-02: the flag, not the product's age; it turns itself off after two weeks), else none.
 * $variantId is the SKU «افزودن به سبد» adds (S21). Needs the product's active variants loaded.
 */
final readonly class ProductCardData
{
    public function __construct(
        public ?int $variantId,
        public ?int $price,
        public ?int $oldPrice,
        public bool $inStock,
        public ?string $badge,
        public ?string $badgeTone,
        public bool $nearExpiry = false,
    ) {}

    public static function for(Product $product): self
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
        );
    }
}
