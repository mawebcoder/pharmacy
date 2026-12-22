<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\AnalyticsPage;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsFormat;
use App\Modules\Seo\Support\AnalyticsGuide;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «منابع ورودی»: where GA4 visitors came from (channels against the comparison period, sources and mediums, campaigns)
 * and which of them engaged and bought.
 */
final class AnalyticsAcquisition extends AnalyticsPage
{
    private const array KINDS = ['channel' => 'کانال', 'source' => 'منبع / رسانه', 'campaign' => 'کمپین'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsPointingIn;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'منابع ورودی';

    protected static ?string $title = 'منابع ورودی (گوگل آنالیتیکس)';

    protected static ?string $slug = 'marketing/analytics/acquisition';

    protected function charts(): array
    {
        return [
            $this->chart('channels'),
            $this->chart('channel_value'),
            $this->chart('top_sources', full: true),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'acquisition';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::acquisition();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->acquisition($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        return [
            ...array_map(fn (array $row): array => [
                'kind' => 'channel',
                'name' => AnalyticsFormat::channel((string) $row['sessionDefaultChannelGroup']),
                'ga4_name' => $row['sessionDefaultChannelGroup'],
                'sessions' => $row['sessions_after'],
                'sessions_before' => $row['sessions_before'],
                'sessions_change' => $row['sessions_change'],
                'activeUsers' => $row['activeUsers_after'],
                'engagementRate' => $row['engagementRate_after'],
                'keyEvents' => $row['keyEvents_after'],
                'ecommercePurchases' => $row['ecommercePurchases_after'],
                'purchaseRevenue' => $row['purchaseRevenue_after'],
            ], $snapshot->dataset('channels')),
            ...array_map(fn (array $row): array => ['kind' => 'source', 'name' => $row['sessionSourceMedium'], 'ga4_name' => $row['sessionSourceMedium'], ...array_diff_key($row, ['sessionSourceMedium' => true])], $snapshot->dataset('source_medium')),
            ...array_map(fn (array $row): array => ['kind' => 'campaign', 'name' => $row['sessionCampaignName'], 'ga4_name' => $row['sessionCampaignName'], ...array_diff_key($row, ['sessionCampaignName' => true])], $snapshot->dataset('campaigns')),
        ];
    }

    protected function searchableKeys(): array
    {
        return ['name', 'ga4_name'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('کانال‌ها، منبع‌ها و کمپین‌ها')
            ->description('هر ردیف یک کانال (با دورهٔ مقایسه)، یک منبع / رسانه یا یک کمپین (utm_campaign)، با جلسه، کاربر، نرخ تعامل، رویداد کلیدی، خرید و درآمد به تومان. نوع ردیف را از فیلتر انتخاب کنید.')
            ->columns([
                TextColumn::make('kind')->label('نوع')->badge()->formatStateUsing(fn (string $state): string => self::KINDS[$state] ?? $state),
                TextColumn::make('name')->label('نام')->wrap(),
                TextColumn::make('ga4_name')->label('نام در GA4')->toggleable(isToggledHiddenByDefault: true),
                $this->countColumn('sessions', 'جلسه'),
                $this->countColumn('sessions_before', 'جلسهٔ قبل', hidden: true),
                $this->changeColumn('sessions_change', 'تغییر جلسه'),
                $this->countColumn('activeUsers', 'کاربر'),
                $this->rateColumn('engagementRate', 'نرخ تعامل'),
                $this->countColumn('keyEvents', 'رویداد کلیدی'),
                $this->countColumn('ecommercePurchases', 'خرید'),
                $this->tomanColumn('purchaseRevenue', 'درآمد (تومان)'),
            ])
            ->filters([SelectFilter::make('kind')->label('نوع')->options(self::KINDS)])
            ->defaultSort('sessions', 'desc');
    }
}
