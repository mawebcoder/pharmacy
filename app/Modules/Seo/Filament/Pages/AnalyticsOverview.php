<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\AnalyticsPage;
use App\Modules\Seo\Filament\Widgets\AnalyticsRealtime;
use App\Modules\Seo\Filament\Widgets\AnalyticsStats;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsGuide;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «نمای کلی آنالیتیکس»: GA4 users, sessions, engagement, page views, add-to-carts, purchases, revenue and conversion
 * rate against the comparison period, day by day, and the last 30 minutes live.
 */
final class AnalyticsOverview extends AnalyticsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'نمای کلی آنالیتیکس';

    protected static ?string $title = 'نمای کلی گوگل آنالیتیکس';

    protected static ?string $slug = 'marketing/analytics/overview';

    protected function charts(): array
    {
        return [
            AnalyticsStats::make(),
            $this->chart('daily_traffic'),
            $this->chart('daily_commerce'),
            AnalyticsRealtime::make(),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'overview';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::overview();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->overview($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        return [
            ...array_map(fn (array $row): array => ['kind' => 'current', ...$row], $snapshot->dataset('daily.current')),
            ...array_map(fn (array $row): array => ['kind' => 'baseline', ...$row], $snapshot->dataset('daily.baseline')),
        ];
    }

    protected function searchableKeys(): array
    {
        return ['date'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('ارقام روز به روز')
            ->description('هر ردیف یک روز از GA4: کاربر، جلسه، بازدید صفحه، نرخ تعامل، رویداد کلیدی، افزودن به سبد، خرید و درآمد (تومان)، برای این دوره و دورهٔ مقایسه.')
            ->columns([
                TextColumn::make('date')->label('تاریخ (میلادی)')->sortable(),
                TextColumn::make('kind')->label('دوره')->badge()->formatStateUsing(fn (string $state): string => $state === 'current' ? 'این دوره' : 'دورهٔ مقایسه'),
                $this->countColumn('activeUsers', 'کاربر'),
                $this->countColumn('sessions', 'جلسه'),
                $this->countColumn('screenPageViews', 'بازدید صفحه'),
                $this->rateColumn('engagementRate', 'نرخ تعامل'),
                $this->countColumn('keyEvents', 'رویداد کلیدی'),
                $this->countColumn('addToCarts', 'افزودن به سبد'),
                $this->countColumn('ecommercePurchases', 'خرید'),
                $this->tomanColumn('purchaseRevenue', 'درآمد (تومان)'),
            ])
            ->filters([SelectFilter::make('kind')->label('دوره')->options(['current' => 'این دوره', 'baseline' => 'دورهٔ مقایسه'])])
            ->defaultSort('date', 'desc');
    }
}
