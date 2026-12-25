<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\ProductReviewFactory;
use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Shared\Contracts\HasActivityLogLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A customer's comment on a product (owner, 2026-12-24): text only, shown once an admin approves it, answered only by
 * an admin. The customer and the admins are referred to by id only (Identity owns them). viewed_at is set by the
 * admin's «دیده شد»; until then the comment is counted as unseen on the admin menu. Only the admins' changes are logged
 * (status, answer, seen), not what the customer wrote.
 */
final class ProductReview extends Model implements HasActivityLogLabel
{
    /** @use HasFactory<ProductReviewFactory> */
    use HasFactory;

    use LogsActivity;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_PRODUCT_ID = 'product_id';

    public const string COLUMN_CUSTOMER_ID = 'customer_id';

    public const string COLUMN_BODY = 'body';

    /** Stars, 1 to 5 (owner, 2026-12-26); null on comments written before stars existed. */
    public const string COLUMN_RATING = 'rating';

    public const int MIN_RATING = 1;

    public const int MAX_RATING = 5;

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_HELPFUL_COUNT = 'helpful_count';

    public const string COLUMN_ADMIN_REPLY = 'admin_reply';

    public const string COLUMN_REPLIED_BY_ADMIN_ID = 'replied_by_admin_id';

    public const string COLUMN_REPLIED_AT = 'replied_at';

    public const string COLUMN_VIEWED_BY_ADMIN_ID = 'viewed_by_admin_id';

    public const string COLUMN_VIEWED_AT = 'viewed_at';

    public const string COLUMN_CREATED_AT = 'created_at';

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getProductId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_PRODUCT_ID);
    }

    public function setProductId(int $productId): static
    {
        return $this->setAttribute(self::COLUMN_PRODUCT_ID, $productId);
    }

    public function getCustomerId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_CUSTOMER_ID);
    }

    public function setCustomerId(int $customerId): static
    {
        return $this->setAttribute(self::COLUMN_CUSTOMER_ID, $customerId);
    }

    public function getBody(): string
    {
        return (string) $this->getAttribute(self::COLUMN_BODY);
    }

    public function setBody(string $body): static
    {
        return $this->setAttribute(self::COLUMN_BODY, $body);
    }

    public function getRating(): ?int
    {
        $rating = $this->getAttribute(self::COLUMN_RATING);

        return $rating === null ? null : (int) $rating;
    }

    public function setRating(int $rating): static
    {
        return $this->setAttribute(self::COLUMN_RATING, $rating);
    }

    public function getStatus(): ProductReviewStatus
    {
        return $this->getAttribute(self::COLUMN_STATUS);
    }

    public function setStatus(ProductReviewStatus $status): static
    {
        return $this->setAttribute(self::COLUMN_STATUS, $status);
    }

    public function getHelpfulCount(): int
    {
        return (int) $this->getAttribute(self::COLUMN_HELPFUL_COUNT);
    }

    public function getAdminReply(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_ADMIN_REPLY);

        return $value === null ? null : (string) $value;
    }

    public function setAdminReply(?string $reply): static
    {
        return $this->setAttribute(self::COLUMN_ADMIN_REPLY, $reply);
    }

    public function getRepliedByAdminId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_REPLIED_BY_ADMIN_ID);

        return $value === null ? null : (int) $value;
    }

    public function setRepliedByAdminId(?int $adminId): static
    {
        return $this->setAttribute(self::COLUMN_REPLIED_BY_ADMIN_ID, $adminId);
    }

    public function getRepliedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_REPLIED_AT);
    }

    public function setRepliedAt(?Carbon $at): static
    {
        return $this->setAttribute(self::COLUMN_REPLIED_AT, $at);
    }

    public function getViewedByAdminId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_VIEWED_BY_ADMIN_ID);

        return $value === null ? null : (int) $value;
    }

    public function setViewedByAdminId(?int $adminId): static
    {
        return $this->setAttribute(self::COLUMN_VIEWED_BY_ADMIN_ID, $adminId);
    }

    public function getViewedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_VIEWED_AT);
    }

    public function setViewedAt(?Carbon $at): static
    {
        return $this->setAttribute(self::COLUMN_VIEWED_AT, $at);
    }

    public function isViewed(): bool
    {
        return $this->getViewedAt() !== null;
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getProduct(): ?Product
    {
        return $this->getRelationValue('product');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where(self::COLUMN_STATUS, ProductReviewStatus::Approved);
    }

    /**
     * The comments no admin has pressed «دیده شد» on yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUnviewed(Builder $query): void
    {
        $query->whereNull(self::COLUMN_VIEWED_AT);
    }

    public function activityLogLabel(): string
    {
        return 'نظر محصول #'.$this->getId();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('catalog')
            ->logOnly([self::COLUMN_STATUS, self::COLUMN_ADMIN_REPLY, self::COLUMN_VIEWED_AT])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_PRODUCT_ID => 'integer',
            self::COLUMN_CUSTOMER_ID => 'integer',
            self::COLUMN_RATING => 'integer',
            self::COLUMN_STATUS => ProductReviewStatus::class,
            self::COLUMN_HELPFUL_COUNT => 'integer',
            self::COLUMN_REPLIED_AT => 'datetime',
            self::COLUMN_VIEWED_AT => 'datetime',
        ];
    }
}
