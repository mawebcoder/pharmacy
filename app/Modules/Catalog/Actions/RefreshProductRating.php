<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;

/**
 * Recounts a product's rating from its approved comments' stars (owner, 2026-12-26): the average and how many there
 * are, kept on the product for its cards. Comments without stars (written before them) do not count. It writes the two
 * columns only, so the product's updated_at and its search document are left alone.
 */
final class RefreshProductRating
{
    public function __invoke(int $productId): void
    {
        $rating = ProductReview::query()
            ->approved()
            ->where(ProductReview::COLUMN_PRODUCT_ID, $productId)
            ->whereNotNull(ProductReview::COLUMN_RATING)
            ->toBase()
            ->selectRaw('count(*) as rating_count, avg('.ProductReview::COLUMN_RATING.') as rating_average')
            ->first();
        $count = (int) ($rating->rating_count ?? 0);

        Product::query()->whereKey($productId)->toBase()->update([
            Product::COLUMN_RATING_AVERAGE => $count === 0 ? null : round((float) $rating->rating_average, 2),
            Product::COLUMN_RATING_COUNT => $count,
        ]);
    }
}
