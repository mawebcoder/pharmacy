<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Database\Factories\ProductCategoryMoveFactory;
use App\Modules\Seo\Enums\SeoProposalStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Products the SEO MCP agent proposes to move to another main subcategory (owner, 2026-12-12; skill
 * hutana-seo-optimize), often for a marketing suggestion. It changes the site when the user confirms it in chat
 * (catalog_apply_category_moves) or an admin approves it in «جابه‌جایی محصول‌ها» (both run ApplyProductCategoryMove);
 * an admin can also reject it. before_subcategory_ids keeps each product's main subcategory when it was staged.
 */
final class ProductCategoryMove extends Model
{
    /** @use HasFactory<ProductCategoryMoveFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_TO_SUBCATEGORY_ID = 'to_subcategory_id';

    public const string COLUMN_PRODUCT_IDS = 'product_ids';

    public const string COLUMN_BEFORE_SUBCATEGORY_IDS = 'before_subcategory_ids';

    public const string COLUMN_RATIONALE = 'rationale';

    public const string COLUMN_MARKETING_SUGGESTION_ID = 'marketing_suggestion_id';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_PROPOSED_BY = 'proposed_by';

    public const string COLUMN_REVIEWED_BY = 'reviewed_by';

    public const string COLUMN_REVIEW_NOTE = 'review_note';

    public const string COLUMN_REVIEWED_AT = 'reviewed_at';

    public const string COLUMN_APPLIED_AT = 'applied_at';

    public const string COLUMN_CREATED_AT = 'created_at';

    protected $guarded = [self::COLUMN_ID];

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getToSubcategoryId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_TO_SUBCATEGORY_ID);
    }

    /**
     * @return list<int>
     */
    public function getProductIds(): array
    {
        return array_values(array_map(intval(...), $this->getAttribute(self::COLUMN_PRODUCT_IDS) ?? []));
    }

    /**
     * Each product's main subcategory when the move was staged, keyed by product id (null: it had none).
     *
     * @return array<int, int|null>
     */
    public function getBeforeSubcategoryIds(): array
    {
        $before = [];

        foreach ($this->getAttribute(self::COLUMN_BEFORE_SUBCATEGORY_IDS) ?? [] as $productId => $subcategoryId) {
            $before[(int) $productId] = $subcategoryId === null ? null : (int) $subcategoryId;
        }

        return $before;
    }

    public function getRationale(): string
    {
        return (string) $this->getAttribute(self::COLUMN_RATIONALE);
    }

    public function getMarketingSuggestionId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_MARKETING_SUGGESTION_ID);

        return $value === null ? null : (int) $value;
    }

    public function getStatus(): SeoProposalStatus
    {
        return $this->getAttribute(self::COLUMN_STATUS);
    }

    public function setStatus(SeoProposalStatus $status): static
    {
        return $this->setAttribute(self::COLUMN_STATUS, $status);
    }

    public function isPending(): bool
    {
        return $this->getStatus() === SeoProposalStatus::Pending;
    }

    public function getProposedBy(): string
    {
        return (string) $this->getAttribute(self::COLUMN_PROPOSED_BY);
    }

    public function getReviewNote(): ?string
    {
        return $this->getAttribute(self::COLUMN_REVIEW_NOTE);
    }

    public function getAppliedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_APPLIED_AT);
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    public function markReviewed(SeoProposalStatus $status, ?AdminUser $reviewer, ?string $note): static
    {
        return $this->setStatus($status)->forceFill([
            self::COLUMN_REVIEWED_BY => $reviewer?->getKey(),
            self::COLUMN_REVIEW_NOTE => $note,
            self::COLUMN_REVIEWED_AT => now(),
        ]);
    }

    /**
     * @return BelongsTo<Subcategory, $this>
     */
    public function toSubcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class, self::COLUMN_TO_SUBCATEGORY_ID)->withTrashed();
    }

    public function getToSubcategory(): ?Subcategory
    {
        return $this->getRelationValue('toSubcategory');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_TO_SUBCATEGORY_ID => 'integer',
            self::COLUMN_PRODUCT_IDS => 'array',
            self::COLUMN_BEFORE_SUBCATEGORY_IDS => 'array',
            self::COLUMN_MARKETING_SUGGESTION_ID => 'integer',
            self::COLUMN_STATUS => SeoProposalStatus::class,
            self::COLUMN_REVIEWED_AT => 'datetime',
            self::COLUMN_APPLIED_AT => 'datetime',
        ];
    }
}
