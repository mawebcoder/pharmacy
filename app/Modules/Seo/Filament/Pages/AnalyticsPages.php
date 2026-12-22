<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\AnalyticsPage;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsGuide;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «صفحه‌ها و ورودها»: the most viewed pages and the landing pages, with engagement, key events and revenue, against the
 * comparison period.
 */
final class AnalyticsPages extends AnalyticsPage
{
    private const array KINDS = ['landing' => 'صفحهٔ ورود', 'page' => 'همهٔ بازدیدها'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'صفحه‌ها و ورودها';

    protected static ?string $title = 'صفحه‌ها و صفحه‌های ورود';

    protected static ?string $slug = 'marketing/analytics/pages';

    protected function charts(): array
    {
        return [
            $this->chart('top_pages'),
            $this->chart('landing_pages'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'pages';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::pages();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->pages($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        return [
            ...array_map(fn (array $row): array => [
                'kind' => 'landing',
                'path' => $row['landingPage'],
                'sessions' => $row['sessions_after'],
                'sessions_change' => $row['sessions_change'],
                'views' => null,
                'activeUsers' => $row['activeUsers_after'],
                'engagementRate' => $row['engagementRate_after'],
                'bounceRate' => $row['bounceRate_after'],
                'keyEvents' => $row['keyEvents_after'],
                'ecommercePurchases' => $row['ecommercePurchases_after'],
                'purchaseRevenue' => $row['purchaseRevenue_after'],
            ], $snapshot->dataset('landing_pages')),
            ...array_map(fn (array $row): array => [
                'kind' => 'page',
                'path' => $row['pagePath'],
                'sessions' => null,
                'sessions_change' => null,
                'views' => $row['screenPageViews_after'],
                'views_change' => $row['screenPageViews_change'],
                'activeUsers' => $row['activeUsers_after'],
                'engagementRate' => null,
                'bounceRate' => null,
                'keyEvents' => $row['keyEvents_after'],
                'ecommercePurchases' => null,
                'purchaseRevenue' => null,
            ], $snapshot->dataset('pages')),
        ];
    }

    protected function searchableKeys(): array
    {
        return ['path'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('صفحه‌ها')
            ->description('«صفحهٔ ورود» نخستین صفحهٔ هر جلسه است، با جلسه، تعامل، پرش، خرید و درآمد (تومان)؛ «همهٔ بازدیدها» هر صفحه با بازدید، کاربر و رویداد کلیدی. نوع را از فیلتر انتخاب کنید.')
            ->columns([
                TextColumn::make('path')->label('صفحه')->wrap()->url(fn (array $record): string => url((string) $record['path']), shouldOpenInNewTab: true),
                TextColumn::make('kind')->label('نوع')->badge()->formatStateUsing(fn (string $state): string => self::KINDS[$state] ?? $state),
                $this->countColumn('sessions', 'جلسه'),
                $this->changeColumn('sessions_change', 'تغییر جلسه'),
                $this->countColumn('views', 'بازدید صفحه'),
                $this->countColumn('activeUsers', 'کاربر'),
                $this->rateColumn('engagementRate', 'نرخ تعامل'),
                $this->rateColumn('bounceRate', 'نرخ پرش', hidden: true),
                $this->countColumn('keyEvents', 'رویداد کلیدی'),
                $this->countColumn('ecommercePurchases', 'خرید'),
                $this->tomanColumn('purchaseRevenue', 'درآمد (تومان)'),
            ])
            ->filters([SelectFilter::make('kind')->label('نوع')->options(self::KINDS)])
            ->defaultSort('sessions', 'desc');
    }
}
