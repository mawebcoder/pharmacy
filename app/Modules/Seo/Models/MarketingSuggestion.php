<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Database\Factories\MarketingSuggestionFactory;
use App\Modules\Seo\Enums\MarketingArea;
use App\Modules\Seo\Enums\MarketingSuggestionFixer;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Enums\StagedChangeKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A marketing suggestion the agent saved for an analysis (marketing_save_suggestions), shown on «پیشنهادها»: what to
 * do, where (a site path), the main keyword, priority, impact and effort, the findings it comes from, and an optional
 * before and after text, the skill that carries it out (fixer) and the admin responsible (owner, 2026-12-12). Its
 * status is bookkeeping only (ChangeMarketingSuggestionStatus, logged in MarketingSuggestionEvent); the fixing skill or
 * the admin makes the change itself. Staged changes (an SEO field, a synonym group, a tag or a category move) are rows
 * of this table too (owner, 2026-12-29): change_kind says which, and they move only by being applied or rejected
 * (StagedChange and its models).
 */
final class MarketingSuggestion extends Model
{
    /** @use HasFactory<MarketingSuggestionFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_MARKETING_ANALYSIS_ID = 'marketing_analysis_id';

    public const string COLUMN_BATCH_KEY = 'batch_key';

    public const string COLUMN_BATCH_HASH = 'batch_hash';

    public const string COLUMN_POSITION = 'position';

    public const string COLUMN_AREA = 'area';

    public const string COLUMN_TYPE = 'type';

    public const string COLUMN_FIXER = 'fixer';

    public const string COLUMN_CHANGE_KIND = 'change_kind';

    public const string COLUMN_ASSIGNED_ADMIN_ID = 'assigned_admin_id';

    public const string COLUMN_TITLE = 'title';

    public const string COLUMN_DETAIL = 'detail';

    public const string COLUMN_PRIORITY = 'priority';

    public const string COLUMN_IMPACT = 'impact';

    public const string COLUMN_EFFORT = 'effort';

    public const string COLUMN_TARGET_PATH = 'target_path';

    public const string COLUMN_MAIN_KEYWORD = 'main_keyword';

    public const string COLUMN_FINDING_REFS = 'finding_refs';

    public const string COLUMN_BEFORE_TEXT = 'before_text';

    public const string COLUMN_AFTER_TEXT = 'after_text';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_STATUS_NOTE = 'status_note';

    public const string COLUMN_STATUS_CHANGED_AT = 'status_changed_at';

    public const string COLUMN_CREATED_BY = 'created_by';

    public const string COLUMN_CREATED_AT = 'created_at';

    public const array LEVELS = ['high', 'medium', 'low'];

    protected $guarded = [self::COLUMN_ID];

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    /**
     * The run the suggestion was saved for; null for a staged change, which does not come from a run.
     */
    public function getMarketingAnalysisId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_MARKETING_ANALYSIS_ID);

        return $value === null ? null : (int) $value;
    }

    public function getBatchKey(): ?string
    {
        return $this->getAttribute(self::COLUMN_BATCH_KEY);
    }

    public function getBatchHash(): ?string
    {
        return $this->getAttribute(self::COLUMN_BATCH_HASH);
    }

    public function getPosition(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_POSITION);

        return $value === null ? null : (int) $value;
    }

    /**
     * What the row changes when applied, or null for a marketing idea that changes nothing by itself.
     */
    public function getChangeKind(): ?StagedChangeKind
    {
        return $this->getAttribute(self::COLUMN_CHANGE_KIND);
    }

    public function isStagedChange(): bool
    {
        return $this->getChangeKind() !== null;
    }

    /**
     * The same row as its staged change model (SeoProposal, SynonymProposal, TagProposal or ProductCategoryMove), to
     * apply or reject it; null for an idea.
     */
    public function getStagedChange(): ?StagedChange
    {
        return $this->getChangeKind()?->modelClass()::query()->find($this->getId());
    }

    public function getReviewNote(): ?string
    {
        return $this->getAttribute(StagedChange::COLUMN_REVIEW_NOTE);
    }

    /**
     * Only the marketing ideas, without the staged changes.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeIdeas(Builder $query): Builder
    {
        return $query->whereNull(self::COLUMN_CHANGE_KIND);
    }

    public function getArea(): MarketingArea
    {
        return $this->getAttribute(self::COLUMN_AREA);
    }

    public function getType(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TYPE);
    }

    /**
     * Null for suggestions saved before fixers existed.
     */
    public function getFixer(): ?MarketingSuggestionFixer
    {
        return $this->getAttribute(self::COLUMN_FIXER);
    }

    public function setFixer(MarketingSuggestionFixer $fixer): static
    {
        return $this->setAttribute(self::COLUMN_FIXER, $fixer);
    }

    public function getAssignedAdminId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_ASSIGNED_ADMIN_ID);

        return $value === null ? null : (int) $value;
    }

    public function setAssignedAdminId(?int $adminId): static
    {
        return $this->setAttribute(self::COLUMN_ASSIGNED_ADMIN_ID, $adminId);
    }

    /**
     * @return BelongsTo<AdminUser, $this>
     */
    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, self::COLUMN_ASSIGNED_ADMIN_ID);
    }

    public function getAssignedAdmin(): ?AdminUser
    {
        return $this->getRelationValue('assignedAdmin');
    }

    public function getTitle(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TITLE);
    }

    public function getDetail(): string
    {
        return (string) $this->getAttribute(self::COLUMN_DETAIL);
    }

    public function getPriority(): int
    {
        return (int) $this->getAttribute(self::COLUMN_PRIORITY);
    }

    public function getImpact(): string
    {
        return (string) $this->getAttribute(self::COLUMN_IMPACT);
    }

    public function getEffort(): string
    {
        return (string) $this->getAttribute(self::COLUMN_EFFORT);
    }

    public function getTargetPath(): ?string
    {
        return $this->getAttribute(self::COLUMN_TARGET_PATH);
    }

    public function getMainKeyword(): ?string
    {
        return $this->getAttribute(self::COLUMN_MAIN_KEYWORD);
    }

    /**
     * @return list<string>
     */
    public function getFindingRefs(): array
    {
        return $this->getAttribute(self::COLUMN_FINDING_REFS) ?? [];
    }

    public function getBeforeText(): ?string
    {
        return $this->getAttribute(self::COLUMN_BEFORE_TEXT);
    }

    public function getAfterText(): ?string
    {
        return $this->getAttribute(self::COLUMN_AFTER_TEXT);
    }

    public function getStatus(): MarketingSuggestionStatus
    {
        return $this->getAttribute(self::COLUMN_STATUS);
    }

    public function setStatus(MarketingSuggestionStatus $status): static
    {
        return $this->setAttribute(self::COLUMN_STATUS, $status);
    }

    public function getStatusNote(): ?string
    {
        return $this->getAttribute(self::COLUMN_STATUS_NOTE);
    }

    public function setStatusNote(?string $note): static
    {
        return $this->setAttribute(self::COLUMN_STATUS_NOTE, $note);
    }

    public function getStatusChangedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_STATUS_CHANGED_AT);
    }

    public function setStatusChangedAt(?Carbon $at): static
    {
        return $this->setAttribute(self::COLUMN_STATUS_CHANGED_AT, $at);
    }

    public function getCreatedBy(): string
    {
        return (string) $this->getAttribute(self::COLUMN_CREATED_BY);
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    /**
     * @return BelongsTo<MarketingAnalysis, $this>
     */
    public function analysis(): BelongsTo
    {
        return $this->belongsTo(MarketingAnalysis::class, self::COLUMN_MARKETING_ANALYSIS_ID);
    }

    public function getAnalysis(): ?MarketingAnalysis
    {
        /** @var MarketingAnalysis|null */
        return $this->getRelationValue('analysis');
    }

    /**
     * @return HasMany<MarketingSuggestionEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(MarketingSuggestionEvent::class, MarketingSuggestionEvent::COLUMN_MARKETING_SUGGESTION_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_MARKETING_ANALYSIS_ID => 'integer',
            self::COLUMN_POSITION => 'integer',
            self::COLUMN_AREA => MarketingArea::class,
            self::COLUMN_FIXER => MarketingSuggestionFixer::class,
            self::COLUMN_CHANGE_KIND => StagedChangeKind::class,
            self::COLUMN_ASSIGNED_ADMIN_ID => 'integer',
            self::COLUMN_PRIORITY => 'integer',
            self::COLUMN_FINDING_REFS => 'array',
            self::COLUMN_STATUS => MarketingSuggestionStatus::class,
            self::COLUMN_STATUS_CHANGED_AT => 'datetime',
        ];
    }
}
