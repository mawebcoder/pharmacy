<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Support;

use App\Modules\Catalog\Data\PurchasableVariantData;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Shared\Support\Toman;

/**
 * The GA4 `items` of Hutana's events (owner, 2026-12-11): the SKU code as item_id, the Persian name, brand, category
 * and variant, and the price paid now in toman (GA4 has no rial; amounts are sent labelled USD). Only relations
 * already loaded are read, so a list never queries per product. No customer data.
 *
 * @phpstan-type Item array<string, string|int>
 */
final class AnalyticsItems
{
    public const string CURRENCY = 'USD';

    /**
     * A product, as its given SKU or its default one.
     *
     * @param  array<string, string|int>  $extra  item_list_id, item_list_name, index
     * @return Item
     */
    public static function fromProduct(Product $product, ?ProductVariant $variant = null, int $quantity = 1, array $extra = []): array
    {
        $variant ??= $product->getDefaultVariant();
        $price = $variant?->currentPrice() ?? 0;
        $compareAt = $variant?->compareAtPrice();

        return array_filter([
            'item_id' => $variant?->getSku() ?? (string) $product->getId(),
            'item_name' => $product->getNameFa(),
            'item_brand' => $product->relationLoaded('brand') ? $product->getBrand()?->getNameFa() : null,
            'item_category' => $product->relationLoaded('primaryCategory') ? $product->getPrimaryCategory()?->getNameFa() : null,
            'item_category2' => $product->relationLoaded('primarySubcategory') ? $product->getPrimarySubcategory()?->getNameFa() : null,
            'item_variant' => $variant !== null && $product->relationLoaded('variants') && $product->getVariants()->count() > 1 ? $variant->getTitleFa() : null,
            'price' => Toman::fromRial($price),
            'discount' => $compareAt === null ? null : Toman::fromRial($compareAt - $price),
            'quantity' => $quantity,
            ...$extra,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * A SKU as the cart and checkout see it.
     *
     * @return Item
     */
    public static function fromVariant(PurchasableVariantData $variant, int $quantity): array
    {
        return array_filter([
            'item_id' => $variant->sku,
            'item_name' => $variant->productName,
            'item_brand' => $variant->brandName,
            'item_category' => $variant->categoryName,
            'item_category2' => $variant->subcategoryName,
            'item_variant' => $variant->hasOtherVariants ? $variant->variantTitle : null,
            'price' => Toman::fromRial($variant->price),
            'discount' => $variant->compareAtPrice === null ? null : Toman::fromRial($variant->compareAtPrice - $variant->price),
            'quantity' => $quantity,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * The value of the items in toman: price × quantity summed.
     *
     * @param  list<Item>  $items
     */
    public static function value(array $items): int
    {
        return array_sum(array_map(fn (array $item): int => (int) $item['price'] * (int) $item['quantity'], $items));
    }
}
