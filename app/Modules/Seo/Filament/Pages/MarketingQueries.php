<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\SearchConsoleFindings;
use App\Modules\Seo\Support\SearchConsoleGuide;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * «کلمات کلیدی» of the marketing panel: every search query Google showed Hutana for, with its change against the
 * comparison period; striking-distance, new, lost and decaying queries, cannibalization and low CTR.
 */
final class MarketingQueries extends SearchConsolePage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'کلمات کلیدی';

    protected static ?string $title = 'کلمات کلیدی';

    protected static ?string $slug = 'marketing/queries';

    protected function charts(): array
    {
        return [
            $this->chart('query_scatter', full: true),
            $this->chart('rank_buckets'),
            $this->chart('brand_split'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'queries';
    }

    protected function guide(): array
    {
        return SearchConsoleGuide::queries();
    }

    protected function findings(SearchConsoleFindings $findings, SearchConsoleSnapshot $snapshot): array
    {
        return $findings->queries($snapshot);
    }

    protected function rawRows(SearchConsoleSnapshot $snapshot): array
    {
        return $snapshot->dataset('queries');
    }

    protected function searchableKeys(): array
    {
        return ['query'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('query')->label('عبارت جستجو')->wrap(),
                ...$this->comparedColumns(),
            ])
            ->defaultSort('impressions_after', 'desc');
    }
}
