<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\ProductReview;

/**
 * An admin's answer under a comment (owner, 2026-12-24): only admins answer comments, customers never reply to each
 * other. An empty answer removes it.
 */
final class ReplyToProductReview
{
    public function __invoke(ProductReview $review, ?string $reply, int $adminId): void
    {
        $reply = trim(strip_tags((string) $reply));

        $review->setAdminReply($reply === '' ? null : $reply)
            ->setRepliedByAdminId($reply === '' ? null : $adminId)
            ->setRepliedAt($reply === '' ? null : now())
            ->save();
    }
}
