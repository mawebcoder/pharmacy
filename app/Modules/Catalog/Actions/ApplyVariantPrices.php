<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Data\VariantPriceUpdate;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * Copies new prices from Pricing onto the SKUs (roadmap D3.2): the selling price, the haraj and the latest record id,
 * and the stock that follows the suppliers. Only Pricing's job calls this; the admin never types a selling price.
 * The products' search documents follow (the default SKU may switch).
 */
final class ApplyVariantPrices
{
    /**
     * @param  list<VariantPriceUpdate>  $updates
     */
    public function __invoke(array $updates): void
    {
        if ($updates === []) {
            return;
        }

        $productIds = DB::transaction(function () use ($updates): array {
            $variants = ProductVariant::query()->withTrashed()->whereKey(array_map(fn (VariantPriceUpdate $update): int => $update->variantId, $updates))->get()->keyBy(ProductVariant::COLUMN_ID);
            $productIds = [];

            foreach ($updates as $update) {
                $variant = $variants->get($update->variantId);

                if (! $variant instanceof ProductVariant) {
                    continue;
                }

                $variant->setPrice($update->price)
                    ->setSalePrice($update->salePrice)
                    ->setCurrentPriceId($update->priceRecordId);

                // A SKU an admin holds out of stock stays so whatever its suppliers have (owner, 2026-12-02).
                if ($update->stockStatus !== null && ! $variant->isHeldOutOfStock()) {
                    $variant->setStockStatus($update->stockStatus);
                }

                // While a flash deal runs, its supplier decides «زودمصرف» (SyncFlashDealPrices).
                if ($variant->getFlashDealId() === null) {
                    $variant->setNearExpiry($update->isNearExpiry, $update->expiryDate);
                }

                $variant->save();
                $productIds[$variant->getProductId()] = true;
            }

            return array_keys($productIds);
        });

        ProductsSearchFieldsChanged::dispatch($productIds);
    }
}
