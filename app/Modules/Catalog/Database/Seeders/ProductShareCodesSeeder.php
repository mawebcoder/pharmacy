<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Gives every product without one a random share code (owner, 2026-12-03); new products get theirs when created.
 * Running it again changes nothing.
 */
final class ProductShareCodesSeeder extends Seeder
{
    public function run(): void
    {
        Product::query()
            ->withTrashed()
            ->whereNull(Product::COLUMN_SHARE_CODE)
            ->chunkById(200, function ($products): void {
                foreach ($products as $product) {
                    $product->setShareCode(Product::newShareCode())->saveQuietly();
                }
            });
    }
}
