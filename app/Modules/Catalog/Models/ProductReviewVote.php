<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * «این نظر برایم مفید بود» (owner, 2026-12-24): one customer's vote on one comment, kept so it can be taken back.
 */
final class ProductReviewVote extends Model
{
    public const string COLUMN_ID = 'id';

    public const string COLUMN_REVIEW_ID = 'review_id';

    public const string COLUMN_CUSTOMER_ID = 'customer_id';

    public const string COLUMN_CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    public function getReviewId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_REVIEW_ID);
    }

    public function getCustomerId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_CUSTOMER_ID);
    }
}
