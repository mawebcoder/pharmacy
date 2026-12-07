<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Database\Factories\CollectionProposalFactory;
use App\Modules\Seo\Enums\CollectionProposalAction;
use App\Modules\Seo\Enums\SeoProposalStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A collection proposed by the SEO MCP agent (hutana-seo-mcp): a new collection (name, English name, slug,
 * description, whether it goes live, its products in order) or products to add to an existing one. It changes the
 * site when the user confirms it in chat (catalog_apply_collection_proposals) or an admin approves it in
 * «پیشنهادهای کالکشن» (both run ApplyCollectionProposal); an admin can also reject it. Once a new collection is
 * created, collection_id points to it.
 */
final class CollectionProposal extends Model
{
    /** @use HasFactory<CollectionProposalFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_ACTION = 'action';

    public const string COLUMN_COLLECTION_ID = 'collection_id';

    public const string COLUMN_NAME_FA = 'name_fa';

    public const string COLUMN_NAME_EN = 'name_en';

    public const string COLUMN_SLUG = 'slug';

    public const string COLUMN_DESCRIPTION = 'description';

    public const string COLUMN_IS_ACTIVE = 'is_active';

    public const string COLUMN_PRODUCT_IDS = 'product_ids';

    public const string COLUMN_RATIONALE = 'rationale';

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

    public function getAction(): CollectionProposalAction
    {
        return $this->getAttribute(self::COLUMN_ACTION);
    }

    public function getCollectionId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_COLLECTION_ID);

        return $value === null ? null : (int) $value;
    }

    public function setCollectionId(?int $collectionId): static
    {
        return $this->setAttribute(self::COLUMN_COLLECTION_ID, $collectionId);
    }

    public function getNameFa(): ?string
    {
        return $this->getAttribute(self::COLUMN_NAME_FA);
    }

    public function getNameEn(): ?string
    {
        return $this->getAttribute(self::COLUMN_NAME_EN);
    }

    public function getSlug(): ?string
    {
        return $this->getAttribute(self::COLUMN_SLUG);
    }

    public function getDescription(): ?string
    {
        return $this->getAttribute(self::COLUMN_DESCRIPTION);
    }

    public function getIsActive(): ?bool
    {
        $value = $this->getAttribute(self::COLUMN_IS_ACTIVE);

        return $value === null ? null : (bool) $value;
    }

    /**
     * @return list<int>
     */
    public function getProductIds(): array
    {
        return array_values(array_map(intval(...), $this->getAttribute(self::COLUMN_PRODUCT_IDS) ?? []));
    }

    public function getRationale(): string
    {
        return (string) $this->getAttribute(self::COLUMN_RATIONALE);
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

    public function getReviewedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_REVIEWED_AT);
    }

    public function getAppliedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_APPLIED_AT);
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    /**
     * @param  AdminUser|null  $reviewer  null when the user confirmed in chat
     */
    public function markReviewed(SeoProposalStatus $status, ?AdminUser $reviewer, ?string $note): static
    {
        return $this->setStatus($status)->forceFill([
            self::COLUMN_REVIEWED_BY => $reviewer?->getKey(),
            self::COLUMN_REVIEW_NOTE => $note,
            self::COLUMN_REVIEWED_AT => now(),
        ]);
    }

    /**
     * @return BelongsTo<ProductCollection, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(ProductCollection::class, self::COLUMN_COLLECTION_ID);
    }

    public function getCollection(): ?ProductCollection
    {
        return $this->collection()->withTrashed()->first();
    }

    /**
     * @return BelongsTo<AdminUser, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, self::COLUMN_REVIEWED_BY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_ACTION => CollectionProposalAction::class,
            self::COLUMN_COLLECTION_ID => 'integer',
            self::COLUMN_IS_ACTIVE => 'boolean',
            self::COLUMN_PRODUCT_IDS => 'array',
            self::COLUMN_STATUS => SeoProposalStatus::class,
            self::COLUMN_REVIEWED_AT => 'datetime',
            self::COLUMN_APPLIED_AT => 'datetime',
        ];
    }
}
