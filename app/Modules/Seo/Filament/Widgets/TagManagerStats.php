<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Queries\TagManagerReport;
use App\Modules\Seo\Support\SearchConsoleFormat;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The cards of «کانتینر زنده»: the live version, the workspace's tags, triggers and variables, the unpublished changes,
 * and how many of the site's events a tag carries to GA4. Only on the marketing pages.
 */
final class TagManagerStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    public ?int $snapshotId = null;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 3;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $snapshot = $this->snapshotId === null ? null : TagManagerSnapshot::query()->find($this->snapshotId);

        if ($snapshot === null) {
            return [];
        }

        $live = (array) ($snapshot->getData()['live_version'] ?? []);
        $unpublished = count($snapshot->dataset('unpublished'));
        $coverage = TagManagerReport::coverage($snapshot, AnalyticsSnapshot::latestReady(28, AnalyticsSnapshot::COMPARE_PREVIOUS));
        $covered = count(array_filter($coverage, fn (array $row): bool => $row['status'] !== 'no_tag'));

        return [
            Stat::make('نسخهٔ منتشرشده', $live === [] ? 'هیچ' : SearchConsoleFormat::number((int) $live['container_version_id']))
                ->description((string) ($live['name'] ?? 'کانتینر هنوز منتشر نشده'))
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color($live === [] ? 'danger' : 'success'),
            Stat::make('تغییر منتشرنشده', SearchConsoleFormat::number($unpublished))
                ->description($unpublished === 0 ? 'فضای کاری با نسخهٔ زنده یکی است' : 'در GTM منتظر Submit و Publish')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color($unpublished === 0 ? 'gray' : 'warning'),
            Stat::make('رویدادهای سایت با تگ', SearchConsoleFormat::number($covered).' از '.SearchConsoleFormat::number(count($coverage)))
                ->description('رویدادهایی که دست‌کم یک تگ فعال آن‌ها را به GA4 می‌برد')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color($covered === count($coverage) ? 'success' : 'danger'),
            Stat::make('تگ', SearchConsoleFormat::number(count($snapshot->dataset('tags'))))->description('در فضای کاری')->icon(Heroicon::OutlinedTag),
            Stat::make('تریگر', SearchConsoleFormat::number(count($snapshot->dataset('triggers'))))->description('در فضای کاری')->icon(Heroicon::OutlinedBolt),
            Stat::make('متغیر', SearchConsoleFormat::number(count($snapshot->dataset('variables'))))->description('به‌علاوهٔ '.SearchConsoleFormat::number(count($snapshot->dataset('built_in_variables'))).' متغیر داخلی')->icon(Heroicon::OutlinedVariable),
        ];
    }
}
