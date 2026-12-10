<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Seo\Database\Factories\AnalyticsEventProposalFactory;
use App\Modules\Seo\Enums\AnalyticsEventStage;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A GA4 event the hutana-analytics-events skill proposed for a run (analytics_stage_event_proposals), shown on
 * «پیشنهاد رویدادها»: the event, its funnel stage, its trigger and source file, its parameters, the business question
 * it answers, whether it is a key event, priority and effort. Its status moves like a marketing suggestion's
 * (ChangeAnalyticsEventProposalStatus, logged in AnalyticsEventProposalChange): approved events are built in the code
 * on dev, then marked applied once live. Nothing here changes the site.
 */
final class AnalyticsEventProposal extends Model
{
    /** @use HasFactory<AnalyticsEventProposalFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_MARKETING_ANALYSIS_ID = 'marketing_analysis_id';

    public const string COLUMN_BATCH_KEY = 'batch_key';

    public const string COLUMN_BATCH_HASH = 'batch_hash';

    public const string COLUMN_POSITION = 'position';

    public const string COLUMN_EVENT_NAME = 'event_name';

    public const string COLUMN_STAGE = 'stage';

    public const string COLUMN_TRIGGER = 'trigger';

    public const string COLUMN_SOURCE_FILE = 'source_file';

    public const string COLUMN_TARGET_PATH = 'target_path';

    public const string COLUMN_PARAMETERS = 'parameters';

    public const string COLUMN_QUESTION = 'question';

    public const string COLUMN_EVIDENCE = 'evidence';

    public const string COLUMN_IS_KEY_EVENT = 'is_key_event';

    public const string COLUMN_PRIORITY = 'priority';

    public const string COLUMN_EFFORT = 'effort';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_STATUS_NOTE = 'status_note';

    public const string COLUMN_STATUS_CHANGED_AT = 'status_changed_at';

    public const string COLUMN_CREATED_BY = 'created_by';

    public const string COLUMN_CREATED_AT = 'created_at';

    protected $guarded = [self::COLUMN_ID];

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getMarketingAnalysisId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_MARKETING_ANALYSIS_ID);
    }

    public function getBatchKey(): string
    {
        return (string) $this->getAttribute(self::COLUMN_BATCH_KEY);
    }

    public function getBatchHash(): string
    {
        return (string) $this->getAttribute(self::COLUMN_BATCH_HASH);
    }

    public function getPosition(): int
    {
        return (int) $this->getAttribute(self::COLUMN_POSITION);
    }

    public function getEventName(): string
    {
        return (string) $this->getAttribute(self::COLUMN_EVENT_NAME);
    }

    public function getStage(): AnalyticsEventStage
    {
        return $this->getAttribute(self::COLUMN_STAGE);
    }

    public function getTrigger(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TRIGGER);
    }

    public function getSourceFile(): ?string
    {
        return $this->getAttribute(self::COLUMN_SOURCE_FILE);
    }

    public function getTargetPath(): ?string
    {
        return $this->getAttribute(self::COLUMN_TARGET_PATH);
    }

    /**
     * @return list<array{name: string, value: string}>
     */
    public function getParameters(): array
    {
        return array_values($this->getAttribute(self::COLUMN_PARAMETERS) ?? []);
    }

    public function getQuestion(): string
    {
        return (string) $this->getAttribute(self::COLUMN_QUESTION);
    }

    public function getEvidence(): string
    {
        return (string) $this->getAttribute(self::COLUMN_EVIDENCE);
    }

    public function isKeyEvent(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_KEY_EVENT);
    }

    public function getPriority(): int
    {
        return (int) $this->getAttribute(self::COLUMN_PRIORITY);
    }

    public function getEffort(): string
    {
        return (string) $this->getAttribute(self::COLUMN_EFFORT);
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

    public function getAnalysis(): MarketingAnalysis
    {
        /** @var MarketingAnalysis */
        return $this->getRelationValue('analysis');
    }

    /**
     * Its status changes, oldest first.
     *
     * @return HasMany<AnalyticsEventProposalChange, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(AnalyticsEventProposalChange::class, AnalyticsEventProposalChange::COLUMN_ANALYTICS_EVENT_PROPOSAL_ID)->orderBy(AnalyticsEventProposalChange::COLUMN_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_MARKETING_ANALYSIS_ID => 'integer',
            self::COLUMN_POSITION => 'integer',
            self::COLUMN_STAGE => AnalyticsEventStage::class,
            self::COLUMN_PARAMETERS => 'array',
            self::COLUMN_IS_KEY_EVENT => 'boolean',
            self::COLUMN_PRIORITY => 'integer',
            self::COLUMN_STATUS => MarketingSuggestionStatus::class,
            self::COLUMN_STATUS_CHANGED_AT => 'datetime',
        ];
    }
}
