<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Database\Factories\TagManagerSnapshotFactory;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The Google Tag Manager container as one «به‌روزرسانی از گوگل» read it for «کانتینر زنده» in the marketing panel
 * («بازاریابی»): the workspace's tags, triggers, variables and built-in variables, the live version, the version history
 * and the unpublished changes (TagManagerReport::build()). The page shows the latest ready snapshot. Pruned after
 * config('services.google_tag_manager.snapshot_retention_days').
 */
final class TagManagerSnapshot extends Model
{
    /** @use HasFactory<TagManagerSnapshotFactory> */
    use HasFactory;

    use MassPrunable;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_STATUS = 'status';

    public const string COLUMN_CONTAINER = 'container';

    public const string COLUMN_DATA = 'data';

    public const string COLUMN_ERROR = 'error';

    public const string COLUMN_REQUESTED_BY = 'requested_by';

    public const string COLUMN_STARTED_AT = 'started_at';

    public const string COLUMN_FINISHED_AT = 'finished_at';

    public const string COLUMN_CREATED_AT = 'created_at';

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

    public function getContainer(): ?string
    {
        return $this->getAttribute(self::COLUMN_CONTAINER);
    }

    public function setContainer(?string $container): static
    {
        return $this->setAttribute(self::COLUMN_CONTAINER, $container);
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
     * One list of the snapshot, e.g. `tags` or `versions`.
     *
     * @return list<array<string, mixed>>
     */
    public function dataset(string $key): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = array_values((array) data_get($this->getData(), $key, []));

        return $rows;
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
     * The latest ready snapshot, or null before the first refresh.
     */
    public static function latestReady(): ?self
    {
        $id = self::query()
            ->where(self::COLUMN_STATUS, SearchConsoleSnapshotStatus::Ready)
            ->latest(self::COLUMN_FINISHED_AT)
            ->latest(self::COLUMN_ID)
            ->value(self::COLUMN_ID);

        return $id === null ? null : self::query()->whereKey($id)->first();
    }

    /**
     * The refresh still queued or running, if any.
     */
    public static function unfinished(): ?self
    {
        return self::query()
            ->whereIn(self::COLUMN_STATUS, [SearchConsoleSnapshotStatus::Pending, SearchConsoleSnapshotStatus::Running])
            ->latest(self::COLUMN_ID)
            ->first();
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where(self::COLUMN_CREATED_AT, '<', now()->subDays((int) config('services.google_tag_manager.snapshot_retention_days')));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_STATUS => SearchConsoleSnapshotStatus::class,
            self::COLUMN_DATA => 'array',
            self::COLUMN_REQUESTED_BY => 'integer',
            self::COLUMN_STARTED_AT => 'datetime',
            self::COLUMN_FINISHED_AT => 'datetime',
        ];
    }
}
