<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Models\ProductReview;

/**
 * Approves or rejects a comment (owner, 2026-12-24): only approved comments show on the product page.
 */
final class ChangeProductReviewStatus
{
    public function __invoke(ProductReview $review, ProductReviewStatus $status): void
    {
        if ($review->getStatus() === $status) {
            return;
        }

        $review->setStatus($status)->save();
    }
}
