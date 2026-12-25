<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\ProductReview;

/**
 * «دیده شد» (owner, 2026-12-24): an admin says they have seen a comment; until then it is counted as unseen on the
 * admin menu. Seeing it again keeps the first admin and time.
 */
final class MarkProductReviewViewed
{
    public function __invoke(ProductReview $review, int $adminId): void
    {
        if ($review->isViewed()) {
            return;
        }

        $review->setViewedAt(now())->setViewedByAdminId($adminId)->save();
    }
}
