<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Data\ProductReviewCard;
use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductReviewVote;
use App\Modules\Identity\Queries\CustomerPublicNames;
use App\Modules\Orders\Queries\ProductBuyers;
use App\Modules\Shared\Support\JalaliDate;

/**
 * A product's approved comments for its page (owner, 2026-12-24), newest first, with the names (Identity), the buyer
 * badges (Orders) and the viewer's own «مفید بود» votes.
 */
final readonly class ProductReviews
{
    public function __construct(
        private CustomerPublicNames $names,
        private ProductBuyers $buyers,
    ) {}

    public function count(int $productId): int
    {
        return ProductReview::query()->approved()->where(ProductReview::COLUMN_PRODUCT_ID, $productId)->count();
    }

    /**
     * @return list<ProductReviewCard>
     */
    public function cards(int $productId, ?int $viewerId, int $limit): array
    {
        $reviews = ProductReview::query()
            ->approved()
            ->where(ProductReview::COLUMN_PRODUCT_ID, $productId)
            ->latest(ProductReview::COLUMN_CREATED_AT)
            ->latest(ProductReview::COLUMN_ID)
            ->limit($limit)
            ->get();

        if ($reviews->isEmpty()) {
            return [];
        }

        $customerIds = array_values($reviews->map(fn (ProductReview $review): int => $review->getCustomerId())->unique()->all());
        $names = $this->names->for($customerIds);
        $buyers = array_flip($this->buyers->among($productId, $customerIds));
        $voted = $viewerId === null ? [] : array_flip(ProductReviewVote::query()
            ->where(ProductReviewVote::COLUMN_CUSTOMER_ID, $viewerId)
            ->whereIn(ProductReviewVote::COLUMN_REVIEW_ID, $reviews->modelKeys())
            ->pluck(ProductReviewVote::COLUMN_REVIEW_ID)
            ->map(fn (mixed $id): int => (int) $id)
            ->all());

        return array_values($reviews->map(fn (ProductReview $review): ProductReviewCard => new ProductReviewCard(
            id: $review->getId(),
            authorName: $names[$review->getCustomerId()] ?? CustomerPublicNames::NAMELESS,
            isBuyer: isset($buyers[$review->getCustomerId()]),
            isOwn: $review->getCustomerId() === $viewerId,
            date: JalaliDate::display($review->getCreatedAt()),
            body: $review->getBody(),
            rating: $review->getRating(),
            helpfulCount: $review->getHelpfulCount(),
            votedHelpful: isset($voted[$review->getId()]),
            reply: $review->getAdminReply(),
            replyDate: $review->getAdminReply() === null ? null : JalaliDate::display($review->getRepliedAt()),
        ))->all());
    }

    /**
     * Whether the customer has a comment on the product still waiting for approval, to say so above the form.
     */
    public function hasPending(int $productId, int $customerId): bool
    {
        return ProductReview::query()
            ->where(ProductReview::COLUMN_PRODUCT_ID, $productId)
            ->where(ProductReview::COLUMN_CUSTOMER_ID, $customerId)
            ->where(ProductReview::COLUMN_STATUS, ProductReviewStatus::Pending)
            ->exists();
    }
}
