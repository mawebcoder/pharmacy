<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\AnalyticsPage;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsGuide;
use App\Modules\Seo\Support\AnalyticsSiteEvents;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «رویدادهای دریافتی»: every event GA4 received from hutana.ir against the comparison period, which of the site's 17
 * events have not arrived, and the key events.
 */
final class AnalyticsEvents extends AnalyticsPage
{
    private const array ORIGINS = ['site' => 'سایت هوتانا (از راه GTM)', 'automatic' => 'خود GA4', 'other' => 'ناشناخته'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'رویدادهای دریافتی';

    protected static ?string $title = 'رویدادهای دریافتی در GA4';

    protected static ?string $slug = 'marketing/analytics/events';

    protected function charts(): array
    {
        return [
            $this->chart('site_events'),
            $this->chart('top_events'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'events';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::events();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->events($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        $keyEvents = $snapshot->keyEvents();
        $rows = array_map(fn (array $row): array => [
            'event' => $row['eventName'],
            'label' => AnalyticsSiteEvents::label((string) $row['eventName']),
            'origin' => $row['origin'],
            'stage' => AnalyticsSiteEvents::STAGE_LABELS[AnalyticsSiteEvents::EVENTS[$row['eventName']]['stage'] ?? ''] ?? null,
            'count' => $row['eventCount_after'],
            'count_before' => $row['eventCount_before'],
            'count_change' => $row['eventCount_change'],
            'users' => $row['totalUsers_after'],
            'per_user' => $row['eventCountPerUser_after'],
            'is_key' => in_array($row['eventName'], $keyEvents, true),
            'fires' => AnalyticsSiteEvents::EVENTS[$row['eventName']]['fires'] ?? null,
        ], $snapshot->dataset('events'));
        $seen = array_column($rows, 'event');

        // The site's events that never arrived still get a row, so the table shows them as 0.
        foreach (AnalyticsSiteEvents::EVENTS as $event => $about) {
            if (! in_array($event, $seen, true)) {
                $rows[] = ['event' => $event, 'label' => $about['label'], 'origin' => 'site', 'stage' => AnalyticsSiteEvents::STAGE_LABELS[$about['stage']], 'count' => 0, 'count_before' => 0, 'count_change' => 0, 'users' => 0, 'per_user' => 0, 'is_key' => in_array($event, $keyEvents, true), 'fires' => $about['fires']];
            }
        }

        return $rows;
    }

    protected function filterRows(array $rows, array $filters): array
    {
        $origin = $filters['origin']['value'] ?? null;

        return blank($origin) ? $rows : array_values(array_filter($rows, fn (array $row): bool => $row['origin'] === $origin));
    }

    protected function searchableKeys(): array
    {
        return ['event', 'label'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('همهٔ رویدادها')
            ->description('هر رویدادی که GA4 دریافت کرد، با تعداد، تغییر نسبت به دورهٔ مقایسه، کاربر و میانگین برای هر کاربر؛ منشأ آن (سایت هوتانا، خود GA4 یا ناشناخته)، مرحلهٔ خرید، اینکه کلیدی است و کی فرستاده می‌شود. رویدادهای سایت که نرسیده‌اند با صفر آمده‌اند.')
            ->columns([
                TextColumn::make('event')->label('رویداد')->fontFamily('mono'),
                TextColumn::make('label')->label('نام فارسی'),
                TextColumn::make('origin')->label('منشأ')->badge()->formatStateUsing(fn (string $state): string => self::ORIGINS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'site' => 'primary',
                        'automatic' => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('stage')->label('مرحله')->toggleable(),
                $this->countColumn('count', 'تعداد')->color(fn (array $record): ?string => $record['origin'] === 'site' && $record['count'] === 0 ? 'danger' : null),
                $this->countColumn('count_before', 'تعداد قبل', hidden: true),
                $this->changeColumn('count_change', 'تغییر'),
                $this->countColumn('users', 'کاربر'),
                TextColumn::make('per_user')->label('برای هر کاربر')->sortable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_key')->label('کلیدی')->boolean(),
                TextColumn::make('fires')->label('کی فرستاده می‌شود')->wrap()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([SelectFilter::make('origin')->label('منشأ')->options(self::ORIGINS)])
            ->defaultSort('count', 'desc');
    }
}
