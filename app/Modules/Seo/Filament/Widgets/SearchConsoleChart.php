<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\SearchConsoleCharts;
use Filament\Widgets\ChartWidget;

/**
 * One chart of the marketing panel («بازاریابی»): `chart` names it in SearchConsoleCharts, `snapshotId` is the snapshot
 * the page shows. Only on the marketing pages, never on the dashboard.
 */
final class SearchConsoleChart extends ChartWidget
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

        $snapshot = $this->snapshotId === null ? null : SearchConsoleSnapshot::query()->find($this->snapshotId);

        return $this->definition = $snapshot === null ? null : app(SearchConsoleCharts::class)->definition($this->chart, $snapshot);
    }
}
