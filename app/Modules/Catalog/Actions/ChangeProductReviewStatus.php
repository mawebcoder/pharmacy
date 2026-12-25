<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Models\ProductReview;
use Illuminate\Support\Facades\DB;

/**
 * Approves or rejects a comment (owner, 2026-12-24): only approved comments show on the product page, and only their
 * stars count in the product's rating, which is recounted with the change (owner, 2026-12-26).
 */
final readonly class ChangeProductReviewStatus
{
    public function __construct(private RefreshProductRating $refreshRating) {}

    public function __invoke(ProductReview $review, ProductReviewStatus $status): void
    {
        if ($review->getStatus() === $status) {
            return;
        }

        DB::transaction(function () use ($review, $status): void {
            $review->setStatus($status)->save();
            ($this->refreshRating)($review->getProductId());
        });
    }
}
