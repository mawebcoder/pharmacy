<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

/**
 * One approved comment as the product page shows it (owner, 2026-12-24): the customer's name, the «خریدار این محصول»
 * badge, the date in words («دوم آبان ۱۴۰۵»), its stars (null on comments written before stars), the text, the «مفید بود» votes and whether the viewer gave one, and the
 * admin's answer.
 */
final readonly class ProductReviewCard
{
    public function __construct(
        public int $id,
        public string $authorName,
        public bool $isBuyer,
        public bool $isOwn,
        public string $date,
        public string $body,
        public ?int $rating,
        public int $helpfulCount,
        public bool $votedHelpful,
        public ?string $reply,
        public ?string $replyDate,
    ) {}
}
