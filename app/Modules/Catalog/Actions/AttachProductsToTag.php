<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\Tag;

/**
 * Tags products with a tag; products that already carry it are left as they are. Their search documents are rebuilt,
 * since a product's tags are part of it.
 */
final class AttachProductsToTag
{
    /**
     * @param  list<int>  $productIds
     */
    public function __invoke(Tag $tag, array $productIds): void
    {
        $present = $tag->products()->pluck('products.id')->map(intval(...))->all();
        $new = array_values(array_diff(array_unique($productIds), $present));

        if ($new === []) {
            return;
        }

        $tag->products()->attach($new);

        ProductsSearchFieldsChanged::dispatch($new);
    }
}
