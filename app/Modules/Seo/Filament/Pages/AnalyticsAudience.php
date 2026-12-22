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
 * «مخاطبان و دستگاه‌ها»: who visits hutana.ir in GA4: devices, new and returning visitors, cities and countries,
 * operating systems and browsers, and the busy hours and weekdays.
 */
final class AnalyticsAudience extends AnalyticsPage
{
    private const array KINDS = [
        'device' => 'دستگاه', 'user_type' => 'تازه یا برگشتی', 'city' => 'شهر', 'country' => 'کشور',
        'platform' => 'سیستم‌عامل', 'browser' => 'مرورگر', 'hour' => 'ساعت', 'weekday' => 'روز هفته',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'مخاطبان و دستگاه‌ها';

    protected static ?string $title = 'مخاطبان و دستگاه‌ها';

    protected static ?string $slug = 'marketing/analytics/audience';

    protected function charts(): array
    {
        return [
            $this->chart('devices'),
            $this->chart('user_types'),
            $this->chart('cities'),
            $this->chart('platforms'),
            $this->chart('hours'),
            $this->chart('weekdays'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'audience';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::audience();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->audience($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        $row = fn (string $kind, string $name, array $values): array => [
            'kind' => $kind,
            'name' => $name !== '' ? $name : 'نامشخص',
            'activeUsers' => $values['activeUsers'] ?? null,
            'sessions' => $values['sessions'] ?? null,
            'engagementRate' => $values['engagementRate'] ?? null,
            'ecommercePurchases' => $values['ecommercePurchases'] ?? null,
            'purchaseRevenue' => $values['purchaseRevenue'] ?? null,
        ];

        return [
            ...array_map(fn (array $values): array => $row('device', AnalyticsFormat::device((string) $values['deviceCategory']), [
                'activeUsers' => $values['activeUsers_after'], 'sessions' => $values['sessions_after'], 'engagementRate' => $values['engagementRate_after'],
                'ecommercePurchases' => $values['ecommercePurchases_after'], 'purchaseRevenue' => $values['purchaseRevenue_after'],
            ]), $snapshot->dataset('devices')),
            ...array_map(fn (array $values): array => $row('user_type', AnalyticsFormat::USER_TYPE_LABELS[(string) $values['newVsReturning']] ?? (string) $values['newVsReturning'], $values), $snapshot->dataset('user_types')),
            ...array_map(fn (array $values): array => $row('city', (string) $values['city'], $values), $snapshot->dataset('cities')),
            ...array_map(fn (array $values): array => $row('country', (string) $values['country'], $values), $snapshot->dataset('countries')),
            ...array_map(fn (array $values): array => $row('platform', (string) $values['operatingSystem'], $values), $snapshot->dataset('platforms')),
            ...array_map(fn (array $values): array => $row('browser', (string) $values['browser'], $values), $snapshot->dataset('browsers')),
            ...array_map(fn (array $values): array => $row('hour', 'ساعت '.$values['hour'], $values), $snapshot->dataset('hours')),
            ...array_map(fn (array $values): array => $row('weekday', AnalyticsFormat::WEEKDAY_LABELS[(string) $values['dayOfWeek']] ?? (string) $values['dayOfWeek'], $values), $snapshot->dataset('weekdays')),
        ];
    }

    protected function searchableKeys(): array
    {
        return ['name'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('بخش‌های مخاطب')
            ->description('هر ردیف یک دستگاه، نوع بازدیدکننده، شهر، کشور، سیستم‌عامل، مرورگر، ساعت یا روز هفته، با کاربر، جلسه و هر جا GA4 داد نرخ تعامل، خرید و درآمد (تومان). نوع را از فیلتر انتخاب کنید.')
            ->columns([
                TextColumn::make('kind')->label('نوع')->badge()->formatStateUsing(fn (string $state): string => self::KINDS[$state] ?? $state),
                TextColumn::make('name')->label('نام'),
                $this->countColumn('activeUsers', 'کاربر'),
                $this->countColumn('sessions', 'جلسه'),
                $this->rateColumn('engagementRate', 'نرخ تعامل'),
                $this->countColumn('ecommercePurchases', 'خرید'),
                $this->tomanColumn('purchaseRevenue', 'درآمد (تومان)'),
            ])
            ->filters([SelectFilter::make('kind')->label('نوع')->options(self::KINDS)])
            ->defaultSort('activeUsers', 'desc');
    }
}
