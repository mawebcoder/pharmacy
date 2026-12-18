<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Database\Seeders\ProductsDemoSeeder;

/*
| Local sample products (owner, 2026-12-18): 10 active products, each with one active SKU in stock with a price record.
*/

it('adds 10 active products, each with an active priced SKU, once', function (): void {
    $this->seed(ProductsDemoSeeder::class);
    $this->seed(ProductsDemoSeeder::class);

    $variants = ProductVariant::query()->orderBy(ProductVariant::COLUMN_SKU)->get();

    expect(Product::query()->active()->count())->toBe(10)
        ->and($variants->map(fn (ProductVariant $variant): string => $variant->getSku())->all())
        ->toBe(array_map(fn (int $number): string => sprintf('LOCAL-%04d', $number), range(1, 10)))
        ->and($variants->every(fn (ProductVariant $variant): bool => $variant->isActive()
            && $variant->getStockStatus() === StockStatus::Available
            && $variant->getCurrentPriceId() !== null
            && $variant->getProduct()->getDefaultVariantId() === $variant->getId()))->toBeTrue();
});
