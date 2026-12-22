<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsCharts;
use Filament\Widgets\ChartWidget;

/**
 * One chart of the GA4 pages: `chart` names it in AnalyticsCharts, `snapshotId` is the GA4 snapshot the page shows.
 * Its heading and the one-line description under it say what the chart shows. Only on the marketing pages.
 */
final class AnalyticsChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    public ?int $snapshotId = null;

    public string $chart = '';

    /** @var int|string|array<string, int|null> */
    public int|string|array $span = 1;

    protected ?string $maxHeight = '320px';

    /** @var array{type: string, heading: string, description: string|null, data: array<string, mixed>, options: array<string, mixed>}|null */
    private ?array $definition = null;

    public function getHeading(): ?string
    {
        return $this->definition()['heading'] ?? null;
    }

    public function getDescription(): ?string
    {
        return $this->definition()['description'] ?? null;
    }

    public function getColumnSpan(): int|string|array
    {
        return $this->span;
    }

    protected function getType(): string
    {
        return $this->definition()['type'] ?? 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        return $this->definition()['data'] ?? ['datasets' => [], 'labels' => []];
    }

    /**
     * Null rather than an empty array: Chart.js needs an object, and [] would reach it as a JSON list.
     *
     * @return array<string, mixed>|null
     */
    protected function getOptions(): ?array
    {
        $options = $this->definition()['options'] ?? [];

        return $options === [] ? null : $options;
    }

    /**
     * @return array{type: string, heading: string, description: string|null, data: array<string, mixed>, options: array<string, mixed>}|null
     */
    private function definition(): ?array
    {
        if ($this->definition !== null) {
            return $this->definition;
        }

        $snapshot = $this->snapshotId === null ? null : AnalyticsSnapshot::query()->find($this->snapshotId);

        return $this->definition = $snapshot === null ? null : app(AnalyticsCharts::class)->definition($this->chart, $snapshot);
    }
}
