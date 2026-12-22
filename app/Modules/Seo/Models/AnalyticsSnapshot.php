<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Database\Factories\AnalyticsSnapshotFactory;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Google Analytics 4 data as one «به‌روزرسانی از گوگل» fetched it for the GA4 pages of the marketing panel
 * («بازاریابی»): the period (the last `days` days ending yesterday), the comparison period (the days before, or the same
 * days a year earlier) and every report GA4 answered (AnalyticsReport::build()), plus the reports it could not read
 * (`gaps`). The panel shows the latest ready snapshot for the chosen period and comparison. Pruned after
 * config('services.google_analytics.snapshot_retention_days').
 */
final class AnalyticsSnapshot extends Model
{
    /** @use HasFactory<AnalyticsSnapshotFactory> */
    use HasFactory;

    use MassPrunable;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_DAYS = 'days';

    public const string COLUMN_COMPARE_TO = 'compare_to';

    public const string COLUMN_PERIOD_START = 'period_start';

    public const string COLUMN_PERIOD_END = 'period_end';

    public const string COLUMN_BASELINE_START = 'baseline_start';

    public const string COLUMN_BASELINE_END = 'baseline_end';

    public const string COLUMN_PROPERTY = 'property';

    public const string COLUMN_DATA = 'data';

    public const string COLUMN_ERROR = 'error';

    public const string COLUMN_REQUESTED_BY = 'requested_by';

    public const string COLUMN_STARTED_AT = 'started_at';

    public const string COLUMN_FINISHED_AT = 'finished_at';

    public const string COLUMN_CREATED_AT = 'created_at';

    /** Compare with the same number of days right before. */
    public const string COMPARE_PREVIOUS = 'previous';

    /** Compare with the same days a year earlier. */
    public const string COMPARE_YEAR = 'year_over_year';

    protected $guarded = [self::COLUMN_ID];

    public function getId(): int
    {
        return (int) $this->getKey();
    }

    public function getStatus(): SearchConsoleSnapshotStatus
    {
        return $this->getAttribute(self::COLUMN_STATUS);
    }

    public function setStatus(SearchConsoleSnapshotStatus $status): static
    {
        return $this->setAttribute(self::COLUMN_STATUS, $status);
    }

    public function getDays(): int
    {
        return (int) $this->getAttribute(self::COLUMN_DAYS);
    }

    public function setDays(int $days): static
    {
        return $this->setAttribute(self::COLUMN_DAYS, $days);
    }

    public function getCompareTo(): string
    {
        return (string) $this->getAttribute(self::COLUMN_COMPARE_TO);
    }

    public function setCompareTo(string $compareTo): static
    {
        return $this->setAttribute(self::COLUMN_COMPARE_TO, $compareTo);
    }

    public function getPeriod(): SearchConsolePeriod
    {
        return new SearchConsolePeriod(
            CarbonImmutable::parse($this->getAttribute(self::COLUMN_PERIOD_START)),
            CarbonImmutable::parse($this->getAttribute(self::COLUMN_PERIOD_END)),
        );
    }

    public function getBaseline(): SearchConsolePeriod
    {
        return new SearchConsolePeriod(
            CarbonImmutable::parse($this->getAttribute(self::COLUMN_BASELINE_START)),
            CarbonImmutable::parse($this->getAttribute(self::COLUMN_BASELINE_END)),
        );
    }

    /**
     * The period ending yesterday and its comparison period.
     */
    public function setPeriods(SearchConsolePeriod $period, SearchConsolePeriod $baseline): static
    {
        return $this->setAttribute(self::COLUMN_PERIOD_START, $period->start->toDateString())
            ->setAttribute(self::COLUMN_PERIOD_END, $period->end->toDateString())
            ->setAttribute(self::COLUMN_BASELINE_START, $baseline->start->toDateString())
            ->setAttribute(self::COLUMN_BASELINE_END, $baseline->end->toDateString());
    }

    public function getProperty(): ?string
    {
        return $this->getAttribute(self::COLUMN_PROPERTY);
    }

    public function setProperty(?string $property): static
    {
        return $this->setAttribute(self::COLUMN_PROPERTY, $property);
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return (array) ($this->getAttribute(self::COLUMN_DATA) ?? []);
    }

    /**
     * @param  array<string, mixed>|null  $data
     */
    public function setData(?array $data): static
    {
        return $this->setAttribute(self::COLUMN_DATA, $data);
    }

    /**
     * One list of rows of the snapshot, e.g. `channels` or `daily.current`.
     *
     * @return list<array<string, mixed>>
     */
    public function dataset(string $key): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = array_values((array) data_get($this->getData(), $key, []));

        return $rows;
    }

    /**
     * Totals of the period (`current`) or of the comparison period (`baseline`), keyed by GA4 metric name.
     *
     * @return array<string, int|float>
     */
    public function totals(string $which): array
    {
        /** @var array<string, int|float> $totals */
        $totals = (array) data_get($this->getData(), 'totals.'.$which, []);

        return $totals;
    }

    /**
     * The reports GA4 could not answer in this snapshot, each with the reason in Persian.
     *
     * @return array<string, string>
     */
    public function gaps(): array
    {
        /** @var array<string, string> $gaps */
        $gaps = (array) data_get($this->getData(), 'gaps', []);

        return $gaps;
    }

    /**
     * The events marked as key events in GA4 when the snapshot was taken.
     *
     * @return list<string>
     */
    public function keyEvents(): array
    {
        return array_values(array_map(strval(...), (array) data_get($this->getData(), 'key_events', [])));
    }

    public function getError(): ?string
    {
        return $this->getAttribute(self::COLUMN_ERROR);
    }

    public function setError(?string $error): static
    {
        return $this->setAttribute(self::COLUMN_ERROR, $error);
    }

    public function getRequestedBy(): ?int
    {
        return $this->getAttribute(self::COLUMN_REQUESTED_BY);
    }

    public function setRequestedBy(?int $adminId): static
    {
        return $this->setAttribute(self::COLUMN_REQUESTED_BY, $adminId);
    }

    public function getStartedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_STARTED_AT);
    }

    public function setStartedAt(?Carbon $startedAt): static
    {
        return $this->setAttribute(self::COLUMN_STARTED_AT, $startedAt);
    }

    public function getFinishedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_FINISHED_AT);
    }

    public function setFinishedAt(?Carbon $finishedAt): static
    {
        return $this->setAttribute(self::COLUMN_FINISHED_AT, $finishedAt);
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    /**
     * @return BelongsTo<AdminUser, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, self::COLUMN_REQUESTED_BY);
    }

    public function getRequester(): ?AdminUser
    {
        return $this->requester()->first();
    }

    /**
     * The latest ready snapshot for a period length and comparison, or null before the first refresh.
     */
    public static function latestReady(int $days, string $compareTo): ?self
    {
        // The id first, then the row, so MySQL never sorts the large JSON (as SearchConsoleSnapshot::latestReady()).
        $id = self::query()
            ->where(self::COLUMN_DAYS, $days)
            ->where(self::COLUMN_COMPARE_TO, $compareTo)
            ->where(self::COLUMN_STATUS, SearchConsoleSnapshotStatus::Ready)
            ->latest(self::COLUMN_FINISHED_AT)
            ->latest(self::COLUMN_ID)
            ->value(self::COLUMN_ID);

        return $id === null ? null : self::query()->whereKey($id)->first();
    }

    /**
     * The refresh still queued or running for a period length and comparison, if any.
     */
    public static function unfinished(int $days, string $compareTo): ?self
    {
        return self::query()
            ->where(self::COLUMN_DAYS, $days)
            ->where(self::COLUMN_COMPARE_TO, $compareTo)
            ->whereIn(self::COLUMN_STATUS, [SearchConsoleSnapshotStatus::Pending, SearchConsoleSnapshotStatus::Running])
            ->latest(self::COLUMN_ID)
            ->first();
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where(self::COLUMN_CREATED_AT, '<', now()->subDays((int) config('services.google_analytics.snapshot_retention_days')));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_STATUS => SearchConsoleSnapshotStatus::class,
            self::COLUMN_DAYS => 'integer',
            self::COLUMN_DATA => 'array',
            self::COLUMN_REQUESTED_BY => 'integer',
            self::COLUMN_STARTED_AT => 'datetime',
            self::COLUMN_FINISHED_AT => 'datetime',
        ];
    }
}
