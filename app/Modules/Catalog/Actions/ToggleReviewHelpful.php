<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Exceptions\ProductReviewRefused;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductReviewVote;
use Illuminate\Support\Facades\DB;

/**
 * «این نظر برایم مفید بود» (owner, 2026-12-24): adds the customer's vote on an approved comment, or takes it back when
 * they already voted, and keeps helpful_count in step. A customer cannot vote on their own comment. Returns whether
 * they vote now.
 *
 * @throws ProductReviewRefused
 */
final class ToggleReviewHelpful
{
    #[\NoDiscard]
    public function __invoke(int $customerId, int $reviewId): bool
    {
        return DB::transaction(function () use ($customerId, $reviewId): bool {
            $review = ProductReview::query()->approved()->lockForUpdate()->find($reviewId);

            if (! $review instanceof ProductReview) {
                throw ProductReviewRefused::notVotable();
            }

            if ($review->getCustomerId() === $customerId) {
                throw ProductReviewRefused::ownReview();
            }

            $removed = ProductReviewVote::query()
                ->where(ProductReviewVote::COLUMN_REVIEW_ID, $reviewId)
                ->where(ProductReviewVote::COLUMN_CUSTOMER_ID, $customerId)
                ->delete();

            if ($removed > 0) {
                ProductReview::query()->whereKey($reviewId)->where(ProductReview::COLUMN_HELPFUL_COUNT, '>', 0)->decrement(ProductReview::COLUMN_HELPFUL_COUNT);

                return false;
            }

            ProductReviewVote::query()->insert([ProductReviewVote::COLUMN_REVIEW_ID => $reviewId, ProductReviewVote::COLUMN_CUSTOMER_ID => $customerId, ProductReviewVote::COLUMN_CREATED_AT => now()]);
            ProductReview::query()->whereKey($reviewId)->increment(ProductReview::COLUMN_HELPFUL_COUNT);

            return true;
        });
    }
}
