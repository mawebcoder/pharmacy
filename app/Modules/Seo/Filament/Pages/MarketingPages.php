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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «صفحات و فرصت‌ها» of the marketing panel: every Hutana page in Google's results with its change, the pages with a low
 * CTR for their position (with the current title and description), decaying pages, and phrases Google ranks a different
 * page for than the one built for them.
 */
final class MarketingPages extends SearchConsolePage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'صفحات و فرصت‌ها';

    protected static ?string $title = 'صفحات و فرصت‌ها';

    protected static ?string $slug = 'marketing/pages';

    protected function charts(): array
    {
        return [
            $this->chart('top_pages', full: true),
            $this->chart('page_types'),
            $this->chart('page_movers'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'pages';
    }

    protected function guide(): array
    {
        return SearchConsoleGuide::pages();
    }

    protected function findings(SearchConsoleFindings $findings, SearchConsoleSnapshot $snapshot): array
    {
        return $findings->pages($snapshot);
    }

    protected function rawRows(SearchConsoleSnapshot $snapshot): array
    {
        return array_map(fn (array $row): array => [
            'path' => $row['path'] ?? $row['page'],
            'type' => $row['type'] ?? 'other',
            ...array_diff_key($row, ['path' => true, 'type' => true]),
        ], $snapshot->dataset('pages'));
    }

    protected function filterRows(array $rows, array $filters): array
    {
        $type = $filters['type']['value'] ?? null;

        return blank($type) ? $rows : array_values(array_filter($rows, fn (array $row): bool => $row['type'] === $type));
    }

    protected function searchableKeys(): array
    {
        return ['path', 'page'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label('صفحه')->wrap()->url(fn (array $record): string => (string) $record['page'], shouldOpenInNewTab: true),
                TextColumn::make('type')->label('نوع')->badge()->formatStateUsing(fn (string $state): string => SearchConsoleFindings::PAGE_TYPE_LABELS[$state] ?? $state),
                ...$this->comparedColumns(),
            ])
            ->filters([
                SelectFilter::make('type')->label('نوع صفحه')->options(SearchConsoleFindings::PAGE_TYPE_LABELS),
            ])
            ->defaultSort('impressions_after', 'desc');
    }
}
