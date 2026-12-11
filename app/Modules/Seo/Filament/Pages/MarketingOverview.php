<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Filament\Widgets\SearchConsoleStats;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\SearchConsoleFindings;
use App\Modules\Seo\Support\SearchConsoleFormat;
use App\Modules\Seo\Support\SearchConsoleGuide;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * «نمای کلی» of the marketing panel: Search Console clicks, impressions, CTR and position against the comparison
 * period, day by day, with the biggest movers and the most valuable next steps from the other pages.
 */
final class MarketingOverview extends SearchConsolePage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'نمای کلی';

    protected static ?string $title = 'نمای کلی جستجوی گوگل';

    protected static ?string $slug = 'marketing/overview';

    protected function charts(): array
    {
        return [
            SearchConsoleStats::make(),
            $this->chart('daily_traffic'),
            $this->chart('daily_quality'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'overview';
    }

    protected function guide(): array
    {
        return SearchConsoleGuide::overview();
    }

    protected function findings(SearchConsoleFindings $findings, SearchConsoleSnapshot $snapshot): array
    {
        return $findings->overview($snapshot);
    }

    protected function rawRows(SearchConsoleSnapshot $snapshot): array
    {
        $baseline = $snapshot->dataset('daily.baseline');
        $rows = array_map(fn (array $row): array => ['period' => 'این دوره', ...$row], $snapshot->dataset('daily.current'));

        foreach ($baseline as $row) {
            $rows[] = ['period' => 'دورهٔ مقایسه', ...$row];
        }

        return $rows;
    }

    protected function searchableKeys(): array
    {
        return ['date', 'period'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label('تاریخ (میلادی)')->sortable(),
                TextColumn::make('period')->label('دوره'),
                TextColumn::make('clicks')->label('کلیک')->sortable()->formatStateUsing(fn (int $state): string => SearchConsoleFormat::number($state)),
                TextColumn::make('impressions')->label('نمایش')->sortable()->formatStateUsing(fn (int $state): string => SearchConsoleFormat::number($state)),
                TextColumn::make('ctr')->label('CTR')->sortable()->formatStateUsing(fn (float|int $state): string => SearchConsoleFormat::percent($state)),
                TextColumn::make('position')->label('میانگین جایگاه')->sortable()->formatStateUsing(fn (float|int $state): string => SearchConsoleFormat::position($state)),
            ])
            ->defaultSort('date', 'desc');
    }
}
