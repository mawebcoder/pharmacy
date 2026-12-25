<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\ProductReview;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * A customer's own comments for «نظرات من» (owner, 2026-12-24), newest first, with their product and status.
 */
final readonly class CustomerReviews
{
    /**
     * @return LengthAwarePaginator<int, ProductReview>
     */
    public function forCustomer(int $customerId, int $perPage = 10): LengthAwarePaginator
    {
        return ProductReview::query()
            ->with('product')
            ->where(ProductReview::COLUMN_CUSTOMER_ID, $customerId)
            ->latest(ProductReview::COLUMN_CREATED_AT)
            ->latest(ProductReview::COLUMN_ID)
            ->paginate($perPage);
    }
}
