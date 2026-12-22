<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFormat;
use App\Modules\Seo\Support\SearchConsoleFormat;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The eight GA4 totals of «نمای کلی آنالیتیکس» (users, sessions, engagement rate, page views, add-to-carts, purchases,
 * revenue, conversion rate) with their change against the comparison period and the period's daily line. Only on the
 * marketing pages.
 */
final class AnalyticsStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    public ?int $snapshotId = null;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $snapshot = $this->snapshotId === null ? null : AnalyticsSnapshot::query()->find($this->snapshotId);

        if ($snapshot === null) {
            return [];
        }

        $now = $snapshot->totals('current');
        $before = $snapshot->totals('baseline');
        $daily = $snapshot->dataset('daily.current');
        $series = fn (string $metric): array => array_map(fn (array $day): float => (float) ($day[$metric] ?? 0), $daily);
        $stat = fn (string $label, string $metric, string $value, Heroicon $icon, bool $rate = false): Stat => $this->stat($label, $value, (float) ($now[$metric] ?? 0), (float) ($before[$metric] ?? 0), $series($metric), $icon, $rate);

        return [
            $stat('کاربر', 'activeUsers', SearchConsoleFormat::number($now['activeUsers'] ?? 0), Heroicon::OutlinedUsers),
            $stat('جلسه', 'sessions', SearchConsoleFormat::number($now['sessions'] ?? 0), Heroicon::OutlinedCursorArrowRays),
            $stat('نرخ تعامل', 'engagementRate', SearchConsoleFormat::percent($now['engagementRate'] ?? 0), Heroicon::OutlinedHandRaised, rate: true),
            $stat('بازدید صفحه', 'screenPageViews', SearchConsoleFormat::number($now['screenPageViews'] ?? 0), Heroicon::OutlinedEye),
            $stat('افزودن به سبد', 'addToCarts', SearchConsoleFormat::number($now['addToCarts'] ?? 0), Heroicon::OutlinedShoppingCart),
            $stat('خرید', 'ecommercePurchases', SearchConsoleFormat::number($now['ecommercePurchases'] ?? 0), Heroicon::OutlinedShoppingBag),
            $stat('درآمد', 'purchaseRevenue', AnalyticsFormat::toman($now['purchaseRevenue'] ?? 0), Heroicon::OutlinedBanknotes),
            $stat('نرخ تبدیل', 'sessionKeyEventRate', SearchConsoleFormat::percent($now['sessionKeyEventRate'] ?? 0), Heroicon::OutlinedArrowTrendingUp, rate: true),
        ];
    }

    /**
     * @param  list<float>  $series
     */
    private function stat(string $label, string $value, float $now, float $before, array $series, Heroicon $icon, bool $rate): Stat
    {
        $stat = Stat::make($label, $value)->icon($icon)->chart($series);

        if ($before === 0.0) {
            return $stat->description('بدون دادهٔ قبلی')->color('gray');
        }

        $change = $rate ? round(($now - $before) * 100, 1) : SearchConsoleFormat::changePercent($before, $now);

        return $stat
            ->description(SearchConsoleFormat::change($change, 1, $rate ? ' واحد' : '٪').' نسبت به قبل')
            ->descriptionIcon($change == 0 ? Heroicon::Minus : ($change > 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown))
            ->color($change == 0 ? 'gray' : ($change > 0 ? 'success' : 'danger'));
    }
}
