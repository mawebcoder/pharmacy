<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\AnalyticsPage;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsFormat;
use App\Modules\Seo\Support\AnalyticsGuide;
use App\Modules\Seo\Support\AnalyticsSiteEvents;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «قیف خرید»: users at each step from seeing a product list to buying (AnalyticsSiteEvents::FUNNEL), against the
 * comparison period, by device and by channel, with the share kept from step to step.
 */
final class AnalyticsFunnel extends AnalyticsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'قیف خرید';

    protected static ?string $title = 'قیف خرید';

    protected static ?string $slug = 'marketing/analytics/funnel';

    protected function charts(): array
    {
        return [
            $this->chart('funnel', full: true),
            $this->chart('funnel_devices'),
            $this->chart('funnel_channels'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'funnel';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::funnel();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->funnel($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        $rows = $this->steps('all', 'همه', $snapshot->dataset('funnel'), $snapshot->dataset('funnel_baseline'));

        foreach (['funnel_devices' => 'deviceCategory', 'funnel_channels' => 'sessionDefaultChannelGroup'] as $dataset => $dimension) {
            $groups = [];

            foreach ($snapshot->dataset($dataset) as $row) {
                $groups[(string) $row[$dimension]][] = $row;
            }

            foreach ($groups as $group => $groupRows) {
                $label = $dimension === 'deviceCategory' ? AnalyticsFormat::device($group) : AnalyticsFormat::channel($group);
                $rows = [...$rows, ...$this->steps($dimension === 'deviceCategory' ? 'device' : 'channel', $label, $groupRows, [])];
            }
        }

        return $rows;
    }

    protected function filterRows(array $rows, array $filters): array
    {
        $segment = $filters['segment']['value'] ?? null;

        return blank($segment) ? $rows : array_values(array_filter($rows, fn (array $row): bool => $row['segment'] === $segment));
    }

    protected function searchableKeys(): array
    {
        return ['group', 'event', 'label'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('مرحله‌های قیف')
            ->description('هر ردیف یک مرحلهٔ قیف برای «همه»، یک دستگاه یا یک کانال: کاربرانی که به آن رسیدند، تعداد رویداد، سهم ماندن نسبت به مرحلهٔ قبل و نسبت به نخستین مرحله، و برای «همه» کاربرهای دورهٔ مقایسه.')
            ->columns([
                TextColumn::make('group')->label('گروه'),
                TextColumn::make('position')->label('مرحله')->sortable()->formatStateUsing(fn (int $state): string => (string) $state),
                TextColumn::make('label')->label('نام مرحله'),
                TextColumn::make('event')->label('رویداد')->toggleable(isToggledHiddenByDefault: true),
                $this->countColumn('users', 'کاربر'),
                $this->countColumn('users_before', 'کاربر دورهٔ مقایسه', hidden: true),
                $this->countColumn('events', 'رویداد'),
                $this->rateColumn('of_previous', 'ماندن از مرحلهٔ قبل'),
                $this->rateColumn('of_first', 'ماندن از ابتدا'),
            ])
            ->filters([SelectFilter::make('segment')->label('بخش')->options(['all' => 'همه', 'device' => 'دستگاه', 'channel' => 'کانال'])])
            ->defaultSort('position');
    }

    /**
     * @param  list<array<string, mixed>>  $current
     * @param  list<array<string, mixed>>  $baseline
     * @return list<array<string, mixed>>
     */
    private function steps(string $segment, string $group, array $current, array $baseline): array
    {
        $users = array_column($current, 'totalUsers', 'eventName');
        $events = array_column($current, 'eventCount', 'eventName');
        $before = array_column($baseline, 'totalUsers', 'eventName');
        $first = (int) ($users[AnalyticsSiteEvents::FUNNEL[0]] ?? 0);
        $previous = null;
        $rows = [];

        foreach (AnalyticsSiteEvents::FUNNEL as $index => $step) {
            $count = (int) ($users[$step] ?? 0);
            $rows[] = [
                'segment' => $segment,
                'group' => $group,
                'position' => $index + 1,
                'event' => $step,
                'label' => AnalyticsSiteEvents::label($step),
                'users' => $count,
                'users_before' => $segment === 'all' ? (int) ($before[$step] ?? 0) : null,
                'events' => (int) ($events[$step] ?? 0),
                'of_previous' => $previous === null ? null : AnalyticsFormat::share($count, $previous),
                'of_first' => AnalyticsFormat::share($count, $first),
            ];
            $previous = $count;
        }

        return $rows;
    }
}
