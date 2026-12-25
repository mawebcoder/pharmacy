<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Shared\Support\PersianNormalizer;

/**
 * A comment a customer typed on a product page: its stars (1 to 5, owner 2026-12-26) and plain text (tags stripped),
 * Persian letters normalised.
 */
final readonly class ProductReviewData
{
    public function __construct(
        public int $productId,
        public int $customerId,
        public string $body,
        public int $rating,
    ) {}

    /**
     * @param  array<string, mixed>  $data  keys are the product_reviews columns (ProductReview::COLUMN_*)
     */
    public static function fromArray(array $data, int $productId, int $customerId): self
    {
        return new self(
            productId: $productId,
            customerId: $customerId,
            body: PersianNormalizer::normalize(trim(strip_tags((string) ($data[ProductReview::COLUMN_BODY] ?? '')))),
            rating: (int) ($data[ProductReview::COLUMN_RATING] ?? 0),
        );
    }
}
