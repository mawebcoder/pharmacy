<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\SearchConsoleFormat;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The four Search Console totals of the marketing overview (clicks, impressions, CTR, average position) with their
 * change against the comparison period and the period's daily line. Only on the marketing pages.
 */
final class SearchConsoleStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    public ?int $snapshotId = null;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $snapshot = $this->snapshotId === null ? null : SearchConsoleSnapshot::query()->find($this->snapshotId);

        if ($snapshot === null) {
            return [];
        }

        $now = $snapshot->totals('current');
        $before = $snapshot->totals('baseline');
        $daily = $snapshot->dataset('daily.current');
        usort($daily, fn (array $a, array $b): int => strcmp((string) $a['date'], (string) $b['date']));

        return [
            $this->stat('کلیک', SearchConsoleFormat::number($now['clicks'] ?? 0), (float) ($now['clicks'] ?? 0), (float) ($before['clicks'] ?? 0), array_column($daily, 'clicks'), Heroicon::OutlinedCursorArrowRays),
            $this->stat('نمایش', SearchConsoleFormat::number($now['impressions'] ?? 0), (float) ($now['impressions'] ?? 0), (float) ($before['impressions'] ?? 0), array_column($daily, 'impressions'), Heroicon::OutlinedEye),
            $this->stat('CTR', SearchConsoleFormat::percent($now['ctr'] ?? 0), (float) ($now['ctr'] ?? 0), (float) ($before['ctr'] ?? 0), array_map(fn (array $day): float => round($day['ctr'] * 100, 1), $daily), Heroicon::OutlinedArrowTrendingUp),
            $this->stat('میانگین جایگاه', SearchConsoleFormat::position($now['position'] ?? 0), (float) ($now['position'] ?? 0), (float) ($before['position'] ?? 0), array_map(fn (array $day): float => -$day['position'], $daily), Heroicon::OutlinedTrophy, lowerIsBetter: true),
        ];
    }

    /**
     * @param  list<int|float>  $series
     */
    private function stat(string $label, string $value, float $now, float $before, array $series, Heroicon $icon, bool $lowerIsBetter = false): Stat
    {
        $stat = Stat::make($label, $value)->icon($icon)->chart($series);

        if ($before === 0.0 || $now === 0.0 && $lowerIsBetter) {
            return $stat->description('بدون دادهٔ قبلی')->color('gray');
        }

        $change = $lowerIsBetter ? round($now - $before, 1) : SearchConsoleFormat::changePercent($before, $now);
        $isBetter = $lowerIsBetter ? $change < 0 : $change > 0;

        return $stat
            ->description(($lowerIsBetter ? SearchConsoleFormat::change($change, 1).' پله' : SearchConsoleFormat::change($change, 1, '٪')).' نسبت به قبل')
            ->descriptionIcon($change == 0 ? Heroicon::Minus : ($isBetter ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown))
            ->color($change == 0 ? 'gray' : ($isBetter ? 'success' : 'danger'));
    }
}
