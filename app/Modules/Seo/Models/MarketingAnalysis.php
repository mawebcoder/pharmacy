<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Seo\Database\Factories\MarketingAnalysisFactory;
use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Support\MarketingDatasets;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One run of a marketing skill, saved by the agent through the SEO MCP server (marketing_save_analysis) and shown on
 * that skill's page and on «تحلیل‌ها»: the skill, the pipeline pass it belongs to (run_key), the period, the areas
 * covered, the sources it read (each with its window and when it was read), the sources it could not read, sections of
 * findings (each observed or assumed) and datasets drawn as stats, charts and tables. It never changes; every run of a
 * skill is a new row, and the skill's page shows the latest.
 *
 * @phpstan-import-type Dataset from MarketingDatasets
 *
 * @phpstan-type Finding array{id: string, severity: string, title: string, detail: string, basis: string, metrics: list<array{name: string, value: string|int|float, unit: string|null}>, paths: list<string>}
 * @phpstan-type Section array{area: string, title: string, summary: string|null, findings: list<Finding>}
 * @phpstan-type Source array{tool: string, window_start: string|null, window_end: string|null, captured_at: string, reference: string|null, note: string|null}
 * @phpstan-type Gap array{source: string, reason: string}
 */
final class MarketingAnalysis extends Model
{
    /** @use HasFactory<MarketingAnalysisFactory> */
    use HasFactory;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_IDEMPOTENCY_KEY = 'idempotency_key';

    public const string COLUMN_SKILL = 'skill';

    public const string COLUMN_RUN_KEY = 'run_key';

    public const string COLUMN_CONTENT_HASH = 'content_hash';

    public const string COLUMN_TITLE = 'title';

    public const string COLUMN_SUMMARY = 'summary';

    public const string COLUMN_SCOPE = 'scope';

    public const string COLUMN_PERIOD_START = 'period_start';

    public const string COLUMN_PERIOD_END = 'period_end';

    public const string COLUMN_SOURCES = 'sources';

    public const string COLUMN_GAPS = 'gaps';

    public const string COLUMN_SECTIONS = 'sections';

    public const string COLUMN_DATASETS = 'datasets';

    public const string COLUMN_FINDINGS_COUNT = 'findings_count';

    public const string COLUMN_SEARCH_CONSOLE_SNAPSHOT_ID = 'search_console_snapshot_id';

    public const string COLUMN_CREATED_BY = 'created_by';

    public const string COLUMN_CREATED_AT = 'created_at';

    protected $table = 'marketing_analyses';

    protected $guarded = [self::COLUMN_ID];

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getIdempotencyKey(): string
    {
        return (string) $this->getAttribute(self::COLUMN_IDEMPOTENCY_KEY);
    }

    public function setIdempotencyKey(string $key): static
    {
        return $this->setAttribute(self::COLUMN_IDEMPOTENCY_KEY, $key);
    }

    public function getSkill(): MarketingSkill
    {
        return $this->getAttribute(self::COLUMN_SKILL);
    }

    public function setSkill(MarketingSkill $skill): static
    {
        return $this->setAttribute(self::COLUMN_SKILL, $skill);
    }

    public function getRunKey(): ?string
    {
        return $this->getAttribute(self::COLUMN_RUN_KEY);
    }

    public function setRunKey(?string $runKey): static
    {
        return $this->setAttribute(self::COLUMN_RUN_KEY, $runKey);
    }

    public function getContentHash(): string
    {
        return (string) $this->getAttribute(self::COLUMN_CONTENT_HASH);
    }

    public function setContentHash(string $hash): static
    {
        return $this->setAttribute(self::COLUMN_CONTENT_HASH, $hash);
    }

    public function getTitle(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TITLE);
    }

    public function setTitle(string $title): static
    {
        return $this->setAttribute(self::COLUMN_TITLE, $title);
    }

    public function getSummary(): string
    {
        return (string) $this->getAttribute(self::COLUMN_SUMMARY);
    }

    public function setSummary(string $summary): static
    {
        return $this->setAttribute(self::COLUMN_SUMMARY, $summary);
    }

    /**
     * @return list<string>
     */
    public function getScope(): array
    {
        return $this->getAttribute(self::COLUMN_SCOPE) ?? [];
    }

    /**
     * @param  list<string>  $scope
     */
    public function setScope(array $scope): static
    {
        return $this->setAttribute(self::COLUMN_SCOPE, $scope);
    }

    public function getPeriodStart(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_PERIOD_START);
    }

    public function getPeriodEnd(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_PERIOD_END);
    }

    public function setPeriod(?string $start, ?string $end): static
    {
        return $this->setAttribute(self::COLUMN_PERIOD_START, $start)->setAttribute(self::COLUMN_PERIOD_END, $end);
    }

    /**
     * @return list<Source>
     */
    public function getSources(): array
    {
        return $this->getAttribute(self::COLUMN_SOURCES) ?? [];
    }

    /**
     * @param  list<Source>  $sources
     */
    public function setSources(array $sources): static
    {
        return $this->setAttribute(self::COLUMN_SOURCES, $sources);
    }

    /**
     * @return list<Gap>
     */
    public function getGaps(): array
    {
        return $this->getAttribute(self::COLUMN_GAPS) ?? [];
    }

    /**
     * @param  list<Gap>  $gaps
     */
    public function setGaps(array $gaps): static
    {
        return $this->setAttribute(self::COLUMN_GAPS, $gaps);
    }

    /**
     * @return list<Section>
     */
    public function getSections(): array
    {
        return $this->getAttribute(self::COLUMN_SECTIONS) ?? [];
    }

    /**
     * @param  list<Section>  $sections
     */
    public function setSections(array $sections): static
    {
        return $this->setAttribute(self::COLUMN_SECTIONS, $sections)
            ->setAttribute(self::COLUMN_FINDINGS_COUNT, array_sum(array_map(fn (array $section): int => count($section['findings']), $sections)));
    }

    /**
     * @return list<Dataset>
     */
    public function getDatasets(): array
    {
        return $this->getAttribute(self::COLUMN_DATASETS) ?? [];
    }

    /**
     * @param  list<Dataset>  $datasets
     */
    public function setDatasets(array $datasets): static
    {
        return $this->setAttribute(self::COLUMN_DATASETS, $datasets);
    }

    /**
     * @return Dataset|null
     */
    public function dataset(string $key): ?array
    {
        return array_find($this->getDatasets(), fn (array $dataset): bool => $dataset['key'] === $key);
    }

    /**
     * The latest run of a skill, the one its page shows by default.
     */
    public static function latestOf(MarketingSkill $skill): ?self
    {
        return self::query()->where(self::COLUMN_SKILL, $skill)->latest(self::COLUMN_ID)->first();
    }

    public function getFindingsCount(): int
    {
        return (int) $this->getAttribute(self::COLUMN_FINDINGS_COUNT);
    }

    /**
     * Every finding id in the analysis, for suggestions to refer to.
     *
     * @return list<string>
     */
    public function findingIds(): array
    {
        $ids = [];

        foreach ($this->getSections() as $section) {
            array_push($ids, ...array_column($section['findings'], 'id'));
        }

        return $ids;
    }

    public function getSearchConsoleSnapshotId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_SEARCH_CONSOLE_SNAPSHOT_ID);

        return $value === null ? null : (int) $value;
    }

    public function setSearchConsoleSnapshotId(?int $snapshotId): static
    {
        return $this->setAttribute(self::COLUMN_SEARCH_CONSOLE_SNAPSHOT_ID, $snapshotId);
    }

    public function getCreatedBy(): string
    {
        return (string) $this->getAttribute(self::COLUMN_CREATED_BY);
    }

    public function setCreatedBy(string $actor): static
    {
        return $this->setAttribute(self::COLUMN_CREATED_BY, $actor);
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    /**
     * @return HasMany<MarketingSuggestion, $this>
     */
    public function suggestions(): HasMany
    {
        return $this->hasMany(MarketingSuggestion::class, MarketingSuggestion::COLUMN_MARKETING_ANALYSIS_ID);
    }

    /**
     * @return BelongsTo<SearchConsoleSnapshot, $this>
     */
    public function searchConsoleSnapshot(): BelongsTo
    {
        return $this->belongsTo(SearchConsoleSnapshot::class, self::COLUMN_SEARCH_CONSOLE_SNAPSHOT_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_SKILL => MarketingSkill::class,
            self::COLUMN_SCOPE => 'array',
            self::COLUMN_PERIOD_START => 'date',
            self::COLUMN_PERIOD_END => 'date',
            self::COLUMN_SOURCES => 'array',
            self::COLUMN_GAPS => 'array',
            self::COLUMN_SECTIONS => 'array',
            self::COLUMN_DATASETS => 'array',
            self::COLUMN_FINDINGS_COUNT => 'integer',
            self::COLUMN_SEARCH_CONSOLE_SNAPSHOT_ID => 'integer',
        ];
    }
}
