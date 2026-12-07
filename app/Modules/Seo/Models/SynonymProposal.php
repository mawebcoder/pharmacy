<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Search\Models\SearchSynonym;
use App\Modules\Seo\Database\Factories\SynonymProposalFactory;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\SynonymProposalAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A search synonym change proposed by the SEO MCP agent (hutana-search-synonyms): a new group, new synonyms for the
 * group with the same term (search_synonym_id set), or a group to remove (its term and synonyms kept as they were when
 * proposed). It changes the search when the user confirms it in chat (search_apply_synonym_proposals) or an admin
 * approves it in «پیشنهادهای مترادف» (both run ApplySynonymProposal); an admin can also reject it.
 */
final class SynonymProposal extends Model
{
    /** @use HasFactory<SynonymProposalFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_ACTION = 'action';

    public const string COLUMN_SEARCH_SYNONYM_ID = 'search_synonym_id';

    public const string COLUMN_TERM = 'term';

    public const string COLUMN_SYNONYMS = 'synonyms';

    public const string COLUMN_IS_ONE_WAY = 'is_one_way';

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

    public function getAction(): SynonymProposalAction
    {
        return $this->getAttribute(self::COLUMN_ACTION);
    }

    public function getSearchSynonymId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_SEARCH_SYNONYM_ID);

        return $value === null ? null : (int) $value;
    }

    public function setSearchSynonymId(?int $searchSynonymId): static
    {
        return $this->setAttribute(self::COLUMN_SEARCH_SYNONYM_ID, $searchSynonymId);
    }

    public function getTerm(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TERM);
    }

    /**
     * @return list<string>
     */
    public function getSynonyms(): array
    {
        return array_values(array_map(strval(...), $this->getAttribute(self::COLUMN_SYNONYMS) ?? []));
    }

    public function isOneWay(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_ONE_WAY);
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
     * @return BelongsTo<SearchSynonym, $this>
     */
    public function searchSynonym(): BelongsTo
    {
        return $this->belongsTo(SearchSynonym::class, self::COLUMN_SEARCH_SYNONYM_ID);
    }

    public function getSearchSynonym(): ?SearchSynonym
    {
        return $this->searchSynonym()->first();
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
            self::COLUMN_ACTION => SynonymProposalAction::class,
            self::COLUMN_SEARCH_SYNONYM_ID => 'integer',
            self::COLUMN_SYNONYMS => 'array',
            self::COLUMN_IS_ONE_WAY => 'boolean',
            self::COLUMN_STATUS => SeoProposalStatus::class,
            self::COLUMN_REVIEWED_AT => 'datetime',
            self::COLUMN_APPLIED_AT => 'datetime',
        ];
    }
}
