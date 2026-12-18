<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Data\VariantPricingInput;
use App\Modules\Catalog\Models\ProductVariant;

/**
 * The Catalog side of a SKU's price for Pricing (roadmap D3.2): the box price copy, haraj, current price and record,
 * and stock. Includes trashed SKUs' products so a price can still be read.
 */
final readonly class VariantPricingInputs
{
    /**
     * @param  list<int>  $variantIds
     * @return array<int, VariantPricingInput> keyed by variant id
     */
    public function for(array $variantIds): array
    {
        $inputs = [];

        $variants = ProductVariant::query()
            ->withTrashed()
            ->whereKey($variantIds)
            ->with(['product' => fn ($products) => $products->withTrashed()])
            ->get();

        foreach ($variants as $variant) {
            $inputs[$variant->getId()] = new VariantPricingInput(
                variantId: $variant->getId(),
                productId: $variant->getProductId(),
                officialPrice: $variant->getOfficialPrice(),
                salePrice: $variant->getSalePrice(),
                price: $variant->getPrice(),
                currentPriceId: $variant->getCurrentPriceId(),
                stockStatus: $variant->getStockStatus(),
                harajPercent: $variant->getHarajPercent(),
                productHarajPercent: $variant->getProduct()?->getHarajPercent(),
            );
        }

        return $inputs;
    }

    /**
     * @return list<int>
     */
    public function variantIdsOfProduct(int $productId): array
    {
        return array_values(ProductVariant::query()->where(ProductVariant::COLUMN_PRODUCT_ID, $productId)->pluck(ProductVariant::COLUMN_ID)->map(intval(...))->all());
    }
}
