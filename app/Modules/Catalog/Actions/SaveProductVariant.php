<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Data\ProductVariantData;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Exceptions\ProductChangeRefused;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Support\VariantPricing;
use App\Modules\Catalog\Support\VariantSku;
use App\Modules\Pricing\Actions\SaveVariantPrices;
use App\Modules\Pricing\Enums\PriceChangeReason;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a variant: checks the price inputs (VariantPricing), generates a missing SKU, sets the
 * «زودمصرف» flag with its expiry date, and keeps an active product sellable (it must keep an active variant).
 *
 * The price goes to the SKU's price records in the same request (roadmap D3.2, owner 2026-12-17): Pricing writes a
 * new record when the box price, discount, selling price or haraj changed (SaveVariantPrices) and copies the price,
 * box price and stock back onto the SKU (in stock with a price, unless held out of stock by hand).
 */
final class SaveProductVariant
{
    /**
     * @throws ProductChangeRefused
     */
    #[\NoDiscard]
    public function __invoke(Product $product, ProductVariantData $data, ?ProductVariant $variant = null): ProductVariant
    {
        VariantPricing::assertValid($product, $data);

        if ($variant instanceof ProductVariant && $variant->isActive() && ! $data->isActive) {
            DeleteProductVariant::assertNotLastActive($product, $variant);
        }

        $saved = DB::transaction(function () use ($product, $data, $variant): ProductVariant {
            $variant ??= (new ProductVariant)
                ->setProductId($product->getId())
                ->setSort((int) $product->variants()->max(ProductVariant::COLUMN_SORT) + 1)
                ->setPrice(0);
            $isNew = ! $variant->exists;
            $stock = $isNew ? StockStatus::OutOfStock : $variant->getStockStatus();

            $variant
                ->setSku($data->sku ?? ($variant->exists ? $variant->getSku() : VariantSku::next($product->loadMissing('brand'))))
                ->setBarcode($data->barcode)
                ->setTitleFa($data->titleFa)
                ->setHarajPercent($data->harajPercent)
                ->setNearExpiry($data->isNearExpiry, $data->isNearExpiry ? $data->expiryDate : null)
                ->setStockStatus($stock)
                ->setWeightG($data->weightG)
                ->setLengthMm($data->lengthMm)
                ->setWidthMm($data->widthMm)
                ->setHeightMm($data->heightMm)
                ->setDimensionsVerified($data->dimensionsVerified)
                ->setShipSeparately($data->shipSeparately)
                ->setRequiresColdChain($data->requiresColdChain)
                ->setMaxPerOrder($data->maxPerOrder)
                ->setIsActive($data->isActive);

            $harajOnly = ! $isNew && $variant->isDirty(ProductVariant::COLUMN_HARAJ_PERCENT);
            $variant->save();

            app(SaveVariantPrices::class)(
                [$variant->getId() => VariantPricing::priceInput($data)],
                $harajOnly && $data->officialPrice === $variant->getOfficialPrice() ? PriceChangeReason::HarajChanged : PriceChangeReason::PriceChanged,
                UpdateProduct::adminId(),
            );

            return $variant;
        });

        ProductsSearchFieldsChanged::dispatch([$product->getId()]);

        return $saved;
    }
}
