<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Seo\Database\Factories\GtmChangeProposalFactory;
use App\Modules\Seo\Enums\GtmChangeKind;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A change to the Google Tag Manager workspace the hutana-tag-manager skill proposed for a run (gtm_stage_changes),
 * shown on «تغییرات تگ منیجر»: a built-in variable, variable, trigger or tag, its name, its Tag Manager API body, the
 * triggers a tag fires on (by name), why, and how to check it in Preview. It reaches GTM only when the user confirms it
 * in chat or an admin approves it (ApplyGtmChanges, which keeps the GTM id); every status change is logged in
 * GtmChangeProposalChange. Publishing the workspace is a separate confirmation.
 */
final class GtmChangeProposal extends Model
{
    /** @use HasFactory<GtmChangeProposalFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_MARKETING_ANALYSIS_ID = 'marketing_analysis_id';

    public const string COLUMN_BATCH_KEY = 'batch_key';

    public const string COLUMN_BATCH_HASH = 'batch_hash';

    public const string COLUMN_POSITION = 'position';

    public const string COLUMN_KIND = 'kind';

    public const string COLUMN_NAME = 'name';

    public const string COLUMN_RESOURCE = 'resource';

    public const string COLUMN_FIRING_TRIGGERS = 'firing_triggers';

    public const string COLUMN_REASON = 'reason';

    public const string COLUMN_PREVIEW_CHECK = 'preview_check';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_GTM_ID = 'gtm_id';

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

    public function getBatchHash(): string
    {
        return (string) $this->getAttribute(self::COLUMN_BATCH_HASH);
    }

    public function getPosition(): int
    {
        return (int) $this->getAttribute(self::COLUMN_POSITION);
    }

    public function getKind(): GtmChangeKind
    {
        return $this->getAttribute(self::COLUMN_KIND);
    }

    public function getName(): string
    {
        return (string) $this->getAttribute(self::COLUMN_NAME);
    }

    /**
     * The Tag Manager API body, without the firing trigger ids (resolved from getFiringTriggers() when applied).
     *
     * @return array<string, mixed>
     */
    public function getResource(): array
    {
        return (array) ($this->getAttribute(self::COLUMN_RESOURCE) ?? []);
    }

    /**
     * The names of the triggers a tag fires on: built-in («Initialization - All Pages») or created in the workspace.
     *
     * @return list<string>
     */
    public function getFiringTriggers(): array
    {
        return array_values(array_map(strval(...), $this->getAttribute(self::COLUMN_FIRING_TRIGGERS) ?? []));
    }

    public function getReason(): string
    {
        return (string) $this->getAttribute(self::COLUMN_REASON);
    }

    public function getPreviewCheck(): string
    {
        return (string) $this->getAttribute(self::COLUMN_PREVIEW_CHECK);
    }

    public function getStatus(): MarketingSuggestionStatus
    {
        return $this->getAttribute(self::COLUMN_STATUS);
    }

    public function setStatus(MarketingSuggestionStatus $status): static
    {
        return $this->setAttribute(self::COLUMN_STATUS, $status);
    }

    public function getGtmId(): ?string
    {
        return $this->getAttribute(self::COLUMN_GTM_ID);
    }

    public function setGtmId(?string $gtmId): static
    {
        return $this->setAttribute(self::COLUMN_GTM_ID, $gtmId);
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

    /**
     * Its status changes, oldest first.
     *
     * @return HasMany<GtmChangeProposalChange, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(GtmChangeProposalChange::class, GtmChangeProposalChange::COLUMN_GTM_CHANGE_PROPOSAL_ID)->orderBy(GtmChangeProposalChange::COLUMN_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_MARKETING_ANALYSIS_ID => 'integer',
            self::COLUMN_POSITION => 'integer',
            self::COLUMN_KIND => GtmChangeKind::class,
            self::COLUMN_RESOURCE => 'array',
            self::COLUMN_FIRING_TRIGGERS => 'array',
            self::COLUMN_STATUS => MarketingSuggestionStatus::class,
            self::COLUMN_STATUS_CHANGED_AT => 'datetime',
        ];
    }
}
