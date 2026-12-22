<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Queries\TagManagerReport;
use App\Modules\Seo\Support\SearchConsoleCharts;
use Filament\Widgets\ChartWidget;

/**
 * «پوشش رویدادهای سایت» on «کانتینر زنده»: each of the site's events with how many GA4 received in the latest 28-day
 * snapshot, coloured by whether a GTM tag carries it (green carried and arrived, grey carried but not arrived yet, red
 * no tag).
 */
final class TagManagerCoverageChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    public ?int $snapshotId = null;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '420px';

    protected ?string $heading = 'پوشش رویدادهای سایت';

    protected ?string $description = 'هر رویداد سایت و تعدادی که GA4 در ۲۸ روز گذشته دریافت کرد. سبز: تگ دارد و رسیده؛ خاکستری: تگ دارد ولی هنوز نرسیده؛ قرمز: هیچ تگی آن را نمی‌فرستد (یک میله‌ی کوچک نشان داده می‌شود تا دیده شود).';

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $snapshot = $this->snapshotId === null ? null : TagManagerSnapshot::query()->find($this->snapshotId);

        if ($snapshot === null) {
            return ['datasets' => [], 'labels' => []];
        }

        $rows = TagManagerReport::coverage($snapshot, AnalyticsSnapshot::latestReady(28, AnalyticsSnapshot::COMPARE_PREVIOUS));
        $largest = max(1, ...array_map(fn (array $row): int => (int) $row['ga4_events'], $rows));

        return [
            'labels' => array_map(fn (array $row): string => $row['label'].' ('.$row['event'].')', $rows),
            'datasets' => [[
                'label' => 'رسیده به GA4',
                // A sliver for zero, so a red or grey bar is still visible.
                'data' => array_map(fn (array $row): float => max((int) $row['ga4_events'], $largest * 0.01), $rows),
                'backgroundColor' => array_map(fn (array $row): string => match ($row['status']) {
                    'ok' => SearchConsoleCharts::TEAL,
                    'no_tag' => SearchConsoleCharts::RED,
                    default => SearchConsoleCharts::SLATE,
                }, $rows),
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]];
    }
}
