<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Support\MarketingDatasetView;
use Filament\Widgets\ChartWidget;

/**
 * One bar, line or pie dataset of a marketing skill run (`analysisId`, `datasetKey`), on that skill's page. Only on
 * the marketing pages, never on the dashboard.
 */
final class MarketingDatasetChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    public ?int $analysisId = null;

    public string $datasetKey = '';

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

        $dataset = $this->analysisId === null ? null : MarketingAnalysis::query()->find($this->analysisId)?->dataset($this->datasetKey);

        return $this->definition = $dataset === null ? null : MarketingDatasetView::chart($dataset);
    }
}
