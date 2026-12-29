<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\StagedChangeKind;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A change the agent staged that is applied to the site only after the user's yes in chat or an admin's approval: an
 * SEO field, a search synonym group, a tag or a product category move. All of them are rows of marketing_suggestions
 * (owner, 2026-12-29), so they show on «پیشنهادها» with the marketing ideas; each subclass sees only its own kind
 * (change_kind) and keeps what is particular to it in the change JSON column, read and queried as «change->key».
 * The idea columns are filled for the list: area, type, the fixing skill, a title, the reason as detail, and a
 * before and after text.
 */
abstract class StagedChange extends Model
{
    public const string COLUMN_ID = 'id';

    public const string COLUMN_CHANGE_KIND = 'change_kind';

    public const string COLUMN_CHANGE = 'change';

    public const string COLUMN_TITLE = 'title';

    public const string COLUMN_RATIONALE = 'detail';

    public const string COLUMN_TARGET_PATH = 'target_path';

    public const string COLUMN_BEFORE_TEXT = 'before_text';

    public const string COLUMN_AFTER_TEXT = 'after_text';

    public const string COLUMN_FLAGS = 'flags';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_PROPOSED_BY = 'created_by';

    public const string COLUMN_REVIEWED_BY = 'reviewed_by';

    public const string COLUMN_REVIEW_NOTE = 'review_note';

    public const string COLUMN_REVIEWED_AT = 'reviewed_at';

    public const string COLUMN_APPLIED_AT = 'applied_at';

    public const string COLUMN_CREATED_AT = 'created_at';

    private const string CHANGE_PREFIX = 'change->';

    private const int TITLE_MAX = 200;

    protected $table = 'marketing_suggestions';

    /** Filled only by the stage actions; «change->key» attributes cannot pass a column guard. */
    protected $guarded = [];

    abstract public static function kind(): StagedChangeKind;

    /**
     * The title shown on «پیشنهادها», in Persian.
     */
    abstract protected function changeTitle(): string;

    /**
     * What the change does in one line, shown as its after text on «پیشنهادها» when it has none of its own.
     */
    protected function changeSummary(): ?string
    {
        return null;
    }

    /**
     * The site path the change is about, shown on «پیشنهادها», or null.
     */
    protected function targetPath(): ?string
    {
        return null;
    }

    /**
     * Casts for the keys of the change column, by their «change->key» attribute name.
     *
     * @return array<string, string>
     */
    protected function changeCasts(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('change_kind', fn (Builder $query): Builder => $query->where(self::COLUMN_CHANGE_KIND, static::kind()->value));

        static::creating(function (self $change): void {
            $kind = static::kind();
            $change->forceFill([
                self::COLUMN_CHANGE_KIND => $kind->value,
                'area' => $kind->area()->value,
                'type' => $kind->value,
                'fixer' => $kind->fixer()->value,
                'priority' => $change->getAttribute('priority') ?? 2,
                'impact' => $change->getAttribute('impact') ?? 'medium',
                'effort' => $change->getAttribute('effort') ?? 'low',
                'finding_refs' => $change->getAttribute('finding_refs') ?? json_encode([]),
                self::COLUMN_TITLE => Str::limit($change->changeTitle(), self::TITLE_MAX - 3),
                self::COLUMN_TARGET_PATH => Str::limit((string) $change->targetPath(), 250, '') ?: null,
                self::COLUMN_AFTER_TEXT => $change->getAttribute(self::COLUMN_AFTER_TEXT) ?? $change->changeSummary(),
                self::COLUMN_STATUS => $change->getAttribute(self::COLUMN_STATUS) ?? SeoProposalStatus::Pending,
            ]);
        });
    }

    public function getAttribute($key): mixed
    {
        if (str_starts_with($key, self::CHANGE_PREFIX)) {
            $payload = parent::getAttribute(self::COLUMN_CHANGE) ?? [];

            return $this->castChangeValue($key, $payload[substr($key, strlen(self::CHANGE_PREFIX))] ?? null);
        }

        return parent::getAttribute($key);
    }

    public function setAttribute($key, $value): mixed
    {
        if (str_starts_with($key, self::CHANGE_PREFIX) && $value instanceof BackedEnum) {
            $value = $value->value;
        }

        return parent::setAttribute($key, $value);
    }

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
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
            self::COLUMN_CHANGE => 'array',
            self::COLUMN_FLAGS => 'array',
            self::COLUMN_STATUS => SeoProposalStatus::class,
            self::COLUMN_REVIEWED_AT => 'datetime',
            self::COLUMN_APPLIED_AT => 'datetime',
        ];
    }

    private function castChangeValue(string $key, mixed $value): mixed
    {
        $cast = $this->changeCasts()[$key] ?? null;

        if ($value === null || $cast === null) {
            return $value;
        }

        return match (true) {
            $cast === 'integer' => (int) $value,
            $cast === 'boolean' => (bool) $value,
            $cast === 'array' => is_array($value) ? $value : (array) json_decode((string) $value, true),
            is_subclass_of($cast, BackedEnum::class) => $value instanceof BackedEnum ? $value : $cast::from($value),
            default => $value,
        };
    }
}
