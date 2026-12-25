<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Data\ProductReviewData;
use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Exceptions\ProductReviewRefused;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Saves a signed-in customer's comment and stars on an active product (owner, 2026-12-24 and 2026-12-26). It waits for an admin's approval and
 * stays unseen until an admin presses «دیده شد». One comment per product waits at a time: the check and the save run
 * under a lock on the customer and product, so two quick submits cannot both pass the check; the second waits and is
 * refused, or is refused at once when the first holds the lock too long.
 *
 * @throws ProductReviewRefused
 */
final class SubmitProductReview
{
    /**
     * How long one submit may hold the lock, and how long another submit waits for it (seconds).
     */
    private const int LOCK_SECONDS = 10;

    private const int LOCK_WAIT_SECONDS = 5;

    public function __invoke(ProductReviewData $data): ProductReview
    {
        try {
            return Cache::lock('product-review:'.$data->customerId.':'.$data->productId, self::LOCK_SECONDS)
                ->block(self::LOCK_WAIT_SECONDS, fn (): ProductReview => $this->submit($data));
        } catch (LockTimeoutException) {
            throw ProductReviewRefused::alreadyPending();
        }
    }

    /**
     * @throws ProductReviewRefused
     */
    private function submit(ProductReviewData $data): ProductReview
    {
        if (! Product::query()->active()->whereKey($data->productId)->exists()) {
            throw ProductReviewRefused::productUnavailable();
        }

        $pending = ProductReview::query()
            ->where(ProductReview::COLUMN_PRODUCT_ID, $data->productId)
            ->where(ProductReview::COLUMN_CUSTOMER_ID, $data->customerId)
            ->where(ProductReview::COLUMN_STATUS, ProductReviewStatus::Pending)
            ->exists();

        if ($pending) {
            throw ProductReviewRefused::alreadyPending();
        }

        $review = (new ProductReview)
            ->setProductId($data->productId)
            ->setCustomerId($data->customerId)
            ->setBody($data->body)
            ->setRating($data->rating)
            ->setStatus(ProductReviewStatus::Pending);
        $review->save();

        return $review;
    }
}
