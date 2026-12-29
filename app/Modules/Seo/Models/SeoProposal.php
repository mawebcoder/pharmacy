<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Database\Factories\SeoProposalFactory;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One SEO field change proposed by the SEO MCP agent (hutana-seo-mcp phase 1): the record, the field, its value when
 * proposed and the new value. It goes live when the user confirms it in chat (seo_apply_proposals) or an admin
 * approves it in «پیشنهادهای سئو» (both run ApplySeoProposal); an admin can also reject it (RejectSeoProposal).
 */
final class SeoProposal extends Model
{
    /** @use HasFactory<SeoProposalFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_ENTITY_TYPE = 'entity_type';

    public const string COLUMN_ENTITY_ID = 'entity_id';

    public const string COLUMN_URL = 'url';

    public const string COLUMN_FIELD = 'field';

    public const string COLUMN_BEFORE = 'before';

    public const string COLUMN_AFTER = 'after';

    public const string COLUMN_RATIONALE = 'rationale';

    public const string COLUMN_FLAGS = 'flags';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_PROPOSED_BY = 'proposed_by';

    public const string COLUMN_REVIEWED_BY = 'reviewed_by';

    public const string COLUMN_REVIEW_NOTE = 'review_note';

    public const string COLUMN_REVIEWED_AT = 'reviewed_at';

    public const string COLUMN_APPLIED_AT = 'applied_at';

    public const string COLUMN_CREATED_AT = 'created_at';

    /** Supplement, medicine, medical-device or health wording: approving needs a reviewer note. */
    public const string FLAG_YMYL_REVIEW = 'ymyl_review';

    /** The value uses a health-claim word (SeoContentRules::claimWordIn): staged, but shown as a warning. */
    public const string FLAG_CLAIM_WORD = 'claim_word';

    protected $guarded = [self::COLUMN_ID];

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getEntityType(): SeoEntityType
    {
        return $this->getAttribute(self::COLUMN_ENTITY_TYPE);
    }

    public function getEntityId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ENTITY_ID);
    }

    public function getUrl(): string
    {
        return (string) $this->getAttribute(self::COLUMN_URL);
    }

    public function getField(): string
    {
        return (string) $this->getAttribute(self::COLUMN_FIELD);
    }

    public function getBefore(): ?string
    {
        return $this->getAttribute(self::COLUMN_BEFORE);
    }

    public function getAfter(): ?string
    {
        return $this->getAttribute(self::COLUMN_AFTER);
    }

    public function getRationale(): string
    {
        return (string) $this->getAttribute(self::COLUMN_RATIONALE);
    }

    /**
     * @return list<string>
     */
    public function getFlags(): array
    {
        return array_values($this->getAttribute(self::COLUMN_FLAGS) ?? []);
    }

    public function needsYmylReview(): bool
    {
        return in_array(self::FLAG_YMYL_REVIEW, $this->getFlags(), true);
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
            self::COLUMN_ENTITY_TYPE => SeoEntityType::class,
            self::COLUMN_ENTITY_ID => 'integer',
            self::COLUMN_FLAGS => 'array',
            self::COLUMN_STATUS => SeoProposalStatus::class,
            self::COLUMN_REVIEWED_AT => 'datetime',
            self::COLUMN_APPLIED_AT => 'datetime',
        ];
    }
}
