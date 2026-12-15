<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/**
 * Products another module features by id, in its order (a guide's «محصولات این راهنما»; owner, 2026-12-15): only
 * those for sale, loaded with what product cards need.
 */
final readonly class FeaturedProducts
{
    /**
     * @param  list<int>  $ids
     * @return Collection<int, Product>
     */
    public function sellable(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $products = Product::query()->sellable()->whereKey($ids)->with(ProductListing::CARD_RELATIONS)->get()->keyBy(fn (Product $product): int => $product->getId());

        return new Collection(array_values(array_filter(array_map(fn (int $id): ?Product => $products->get($id), $ids))));
    }
}
