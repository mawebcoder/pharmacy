<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Support;

use App\Modules\Catalog\Data\ProductVariantData;
use App\Modules\Catalog\Exceptions\ProductChangeRefused;
use App\Modules\Catalog\Models\Product;
use App\Modules\Pricing\Actions\SaveVariantPrices;
use App\Modules\Pricing\Data\PriceInput;
use App\Modules\Pricing\Exceptions\PriceRefused;

/**
 * Price rules of a variant's admin inputs (roadmap D3.1, D3.2). The price itself is kept in Pricing's price records.
 */
final class VariantPricing
{
    /**
     * The admin's price inputs of a SKU (roadmap D3.2, owner 2026-12-17): the box price, discount and selling price
     * follow Pricing's rules (SaveVariantPrices::assertValid), medicines need a box price, and a haraj percentage
     * (0–90; owner, 2026-11-17) needs a box price to apply to.
     *
     * @throws ProductChangeRefused
     */
    public static function assertValid(Product $product, ProductVariantData $data): void
    {
        $hasBoxPrice = $data->officialPrice !== null && $data->officialPrice > 0;

        if ($product->getProductType()->isMedicine() && ! $hasBoxPrice) {
            throw ProductChangeRefused::officialPriceRequired();
        }

        try {
            SaveVariantPrices::assertValid(self::priceInput($data));
        } catch (PriceRefused $refused) {
            throw new ProductChangeRefused($refused->getMessage(), $refused->getCode(), $refused);
        }

        if ($data->harajPercent !== null && $data->harajPercent > 0 && ! $hasBoxPrice) {
            throw ProductChangeRefused::harajNeedsPrice();
        }

        if ($data->harajPercent !== null && ($data->harajPercent < 0 || $data->harajPercent > 90)) {
            throw ProductChangeRefused::harajPercentOutOfRange();
        }
    }

    public static function priceInput(ProductVariantData $data): PriceInput
    {
        return new PriceInput($data->officialPrice, $data->discountPercent, $data->sellingPrice);
    }
}
