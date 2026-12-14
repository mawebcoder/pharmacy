<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use Illuminate\Database\Eloquent\Collection;

/**
 * Gives products a new main subcategory and its category (products belong to subcategories, as in UpdateProduct); the
 * new subcategory leaves their extra subcategories. The caller runs it inside its transaction and rebuilds the search
 * documents once it has committed.
 */
final class MoveProductsToSubcategory
{
    /**
     * @param  Collection<int, Product>  $products
     */
    public function __invoke(Collection $products, Subcategory $subcategory): void
    {
        foreach ($products as $product) {
            $product->setPrimarySubcategoryId($subcategory->getId())->setPrimaryCategoryId($subcategory->getCategoryId())->save();
            $product->subcategories()->detach($subcategory->getId());
        }
    }
}
