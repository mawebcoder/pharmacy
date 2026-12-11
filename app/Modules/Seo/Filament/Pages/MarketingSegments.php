<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\SearchConsoleFindings;
use App\Modules\Seo\Support\SearchConsoleFormat;
use App\Modules\Seo\Support\SearchConsoleGuide;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «بخش‌بندی» of the marketing panel: Search Console figures by device, country, search appearance (rich results) and
 * search type, with where they differ.
 */
final class MarketingSegments extends SearchConsolePage
{
    public const array SEGMENT_LABELS = ['device' => 'دستگاه', 'country' => 'کشور', 'appearance' => 'نمایش ویژه', 'search_type' => 'نوع جستجو'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'بخش‌بندی';

    protected static ?string $title = 'دستگاه، کشور و نوع نمایش';

    protected static ?string $slug = 'marketing/segments';

    protected function charts(): array
    {
        return [
            $this->chart('devices'),
            $this->chart('countries'),
            $this->chart('appearance'),
            $this->chart('search_types'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'segments';
    }

    protected function guide(): array
    {
        return SearchConsoleGuide::segments();
    }

    protected function findings(SearchConsoleFindings $findings, SearchConsoleSnapshot $snapshot): array
    {
        return $findings->segments($snapshot);
    }

    protected function rawRows(SearchConsoleSnapshot $snapshot): array
    {
        $compared = fn (string $segment, string $key, array $rows): array => array_map(fn (array $row): array => [
            'segment' => $segment,
            'value' => (string) $row[$key],
            'clicks' => $row['clicks_after'],
            'impressions' => $row['impressions_after'],
            'ctr' => $row['ctr_after'],
            'position' => $row['position_after'],
            'clicks_before' => $row['clicks_before'],
            'impressions_before' => $row['impressions_before'],
        ], $rows);
        $current = fn (string $segment, string $key, array $rows): array => array_map(fn (array $row): array => [
            'segment' => $segment,
            'value' => (string) $row[$key],
            'clicks' => $row['clicks'],
            'impressions' => $row['impressions'],
            'ctr' => $row['ctr'],
            'position' => $row['position'],
            'clicks_before' => null,
            'impressions_before' => null,
        ], $rows);

        return array_values([
            ...$compared('device', 'device', $snapshot->dataset('devices')),
            ...$compared('country', 'country', $snapshot->dataset('countries')),
            ...$current('appearance', 'searchAppearance', $snapshot->dataset('appearance')),
            ...$current('search_type', 'type', $snapshot->dataset('search_types')),
        ]);
    }

    protected function filterRows(array $rows, array $filters): array
    {
        $segment = $filters['segment']['value'] ?? null;

        return blank($segment) ? $rows : array_values(array_filter($rows, fn (array $row): bool => $row['segment'] === $segment));
    }

    protected function searchableKeys(): array
    {
        return ['value'];
    }

    protected function rawTable(Table $table): Table
    {
        $number = fn (?int $state): string => SearchConsoleFormat::number($state);

        return $table
            ->columns([
                TextColumn::make('segment')->label('بخش')->badge()->formatStateUsing(fn (string $state): string => self::SEGMENT_LABELS[$state] ?? $state),
                TextColumn::make('value')->label('مقدار')
                    ->formatStateUsing(fn (string $state, array $record): string => $record['segment'] === 'device' ? (SearchConsoleFindings::DEVICE_LABELS[$state] ?? $state) : ($record['segment'] === 'country' ? mb_strtoupper($state) : $state)),
                TextColumn::make('clicks')->label('کلیک')->sortable()->formatStateUsing($number),
                TextColumn::make('clicks_before')->label('کلیک قبل')->sortable()->formatStateUsing($number),
                TextColumn::make('impressions')->label('نمایش')->sortable()->formatStateUsing($number),
                TextColumn::make('impressions_before')->label('نمایش قبل')->sortable()->formatStateUsing($number),
                TextColumn::make('ctr')->label('CTR')->sortable()->formatStateUsing(fn (float|int|null $state): string => SearchConsoleFormat::percent($state)),
                TextColumn::make('position')->label('جایگاه')->sortable()->formatStateUsing(fn (float|int|null $state): string => SearchConsoleFormat::position($state)),
            ])
            ->filters([
                SelectFilter::make('segment')->label('بخش')->options(self::SEGMENT_LABELS),
            ])
            ->defaultSort('impressions', 'desc');
    }
}
