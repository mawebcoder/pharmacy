<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\Product;

/**
 * Sets a product's score from the products table (owner, 2026-12-02) and re-indexes it, so lists re-rank it.
 */
final class SetProductScore
{
    public function __invoke(Product $product, int $score): Product
    {
        $product->setScore($score)->save();
        ProductsSearchFieldsChanged::dispatch([$product->getId()]);

        return $product;
    }
}
