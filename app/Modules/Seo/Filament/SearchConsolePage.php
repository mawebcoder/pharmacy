<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\RequestSearchConsoleRefresh;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Widgets\SearchConsoleChart;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\MarketingDataSources;
use App\Modules\Seo\Support\SearchConsoleFindings;
use App\Modules\Seo\Support\SearchConsoleFormat;
use App\Modules\Seo\Support\SearchConsoleGuide;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * A page of the marketing panel («بازاریابی»): the latest ready Search Console snapshot for the chosen period and
 * comparison, with its charts on top and its guide behind «راهنما», then «تحلیل» (SearchConsoleFindings) and «داده خام» (the snapshot's rows, searchable,
 * sortable and downloadable as CSV). «به‌روزرسانی از گوگل» queues a fresh fetch; the page polls until it is done and
 * then reloads with the new data. Each page is its own Shield permission (View:MarketingOverview, …).
 */
abstract class SearchConsolePage extends Page implements HasTable
{
    use HasPageGuide;
    use HasPageShield;
    use InteractsWithTable;

    public const string NAVIGATION_GROUP = 'بازاریابی';

    public const array DAY_LABELS = [7 => '۷ روز', 28 => '۲۸ روز', 90 => '۳ ماه', 180 => '۶ ماه', 480 => '۱۶ ماه'];

    protected static string|UnitEnum|null $navigationGroup = self::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_SEARCH_CONSOLE;

    #[Url]
    public int $days = 28;

    #[Url]
    public string $compare = SearchConsoleSnapshot::COMPARE_PREVIOUS;

    /**
     * The charts on top of the page, as SearchConsoleChart (or other widget) configurations.
     *
     * @return list<WidgetConfiguration>
     */
    abstract protected function charts(): array;

    /**
     * @return list<array{level: string, title: string, detail: string, items: list<string>, action: string|null}>
     */
    abstract protected function findings(SearchConsoleFindings $findings, SearchConsoleSnapshot $snapshot): array;

    /**
     * The «راهنما» panel: what the page is for, its charts and its words (SearchConsoleGuide).
     *
     * @return array{intro: string, charts: array<string, string>, terms: list<string>}
     */
    abstract protected function guide(): array;

    /**
     * Which Search Console page this is, for where its data comes from (MarketingDataSources).
     *
     * @return 'overview'|'queries'|'pages'|'indexing'|'segments'
     */
    abstract protected function dataSourceKey(): string;

    /**
     * The «داده خام» rows of the snapshot, each a flat array.
     *
     * @return list<array<string, mixed>>
     */
    abstract protected function rawRows(SearchConsoleSnapshot $snapshot): array;

    /**
     * The «داده خام» table's columns, filters and labels.
     */
    abstract protected function rawTable(Table $table): Table;

    /**
     * The keys of a raw row to search in.
     *
     * @return list<string>
     */
    abstract protected function searchableKeys(): array;

    /**
     * The page's guide with the two tabs every Search Console page has.
     *
     * @return array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        $guide = $this->guide();

        return [
            'intro' => $guide['intro'],
            ...MarketingDataSources::searchConsole($this->dataSourceKey()),
            'sections' => [
                'نمودارها' => $guide['charts'],
                'دو زبانهٔ پایین صفحه' => [
                    'تحلیل' => 'نکته‌ها و کارهای پیشنهادی به زبان ساده؛ قرمز «فوری»، نارنجی «فرصت»، سبز «خوب» و آبی «نکته».',
                    'دادهٔ خام' => 'همان عددهای گوگل بدون تغییر، با جستجو، مرتب‌سازی و دانلود CSV.',
                ],
            ],
            'terms' => array_intersect_key(SearchConsoleGuide::TERMS, array_flip($guide['terms'])),
        ];
    }

    public function mount(): void
    {
        if (! array_key_exists($this->days, self::DAY_LABELS)) {
            $this->days = 28;
        }

        if (! in_array($this->compare, [SearchConsoleSnapshot::COMPARE_PREVIOUS, SearchConsoleSnapshot::COMPARE_YEAR], true)) {
            $this->compare = SearchConsoleSnapshot::COMPARE_PREVIOUS;
        }
    }

    public function snapshot(): ?SearchConsoleSnapshot
    {
        return once(fn (): ?SearchConsoleSnapshot => SearchConsoleSnapshot::latestReady($this->days, $this->compare));
    }

    public function unfinished(): ?SearchConsoleSnapshot
    {
        return SearchConsoleSnapshot::unfinished($this->days, $this->compare);
    }

    /**
     * The last refresh that failed after the shown snapshot, to say why the data is older than asked.
     */
    public function lastFailure(): ?SearchConsoleSnapshot
    {
        return SearchConsoleSnapshot::query()
            ->where(SearchConsoleSnapshot::COLUMN_DAYS, $this->days)
            ->where(SearchConsoleSnapshot::COLUMN_COMPARE_TO, $this->compare)
            ->where(SearchConsoleSnapshot::COLUMN_STATUS, SearchConsoleSnapshotStatus::Failed)
            ->where(SearchConsoleSnapshot::COLUMN_ID, '>', $this->snapshot()?->getId() ?? 0)
            ->latest(SearchConsoleSnapshot::COLUMN_ID)
            ->first();
    }

    /**
     * Polled every few seconds while a refresh runs: reloads the page once it is done.
     */
    public function checkRefresh(): void
    {
        if ($this->unfinished() === null) {
            $this->redirect(static::getUrl(['days' => $this->days, 'compare' => $this->compare]), navigate: true);
        }
    }

    public function getSubheading(): ?string
    {
        $snapshot = $this->snapshot();

        if ($snapshot === null) {
            return null;
        }

        $period = $snapshot->getPeriod();
        $baseline = $snapshot->getBaseline();

        return PersianDigits::toPersian(sprintf(
            '%s تا %s، در مقایسه با %s تا %s',
            JalaliDate::display($period->start),
            JalaliDate::display($period->end),
            JalaliDate::display($baseline->start),
            JalaliDate::display($baseline->end),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function getWidgetData(): array
    {
        return ['snapshotId' => $this->snapshot()?->getId()];
    }

    public function content(Schema $schema): Schema
    {
        $snapshot = $this->snapshot();

        return $schema->components([
            // The page's action modals («راهنما», …) render here, above the tabs: the table would otherwise render them
            // inside «داده خام», where they open hidden while «تحلیل» is shown and lock the page's scrolling.
            View::make('seo::filament.search-console-status')->viewData(fn (): array => [
                'snapshot' => $snapshot,
                'unfinished' => $this->unfinished(),
                'failure' => $this->lastFailure(),
                'actionModals' => $this->generateActionModalsHtml(),
            ]),
            // Charts below the status, not above it as header widgets.
            Grid::make(2)
                ->visible($snapshot !== null)
                ->schema(fn (): array => $snapshot === null ? [] : $this->getWidgetsSchemaComponents($this->charts())),
            Tabs::make('marketing')
                ->visible($snapshot !== null)
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('تحلیل')
                        ->icon(Heroicon::OutlinedLightBulb)
                        ->schema([View::make('seo::filament.search-console-findings')->viewData(fn (): array => [
                            'findings' => $snapshot === null ? [] : $this->findings(app(SearchConsoleFindings::class), $snapshot),
                        ])]),
                    Tab::make('داده خام')
                        ->icon(Heroicon::OutlinedTableCells)
                        ->schema([EmbeddedTable::make()]),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $this->rawTable($table)
            ->records(fn (?string $search, ?string $sortColumn, ?string $sortDirection, int|string $page, int|string $recordsPerPage, ?array $filters): LengthAwarePaginator => $this->paginate($search, $sortColumn, $sortDirection, (int) $page, (int) $recordsPerPage, $filters ?? []))
            ->searchable()
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('ردیفی نیست.');
    }

    /**
     * @return list<Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->guideAction(),
            ActionGroup::make(array_map(
                fn (int $days, string $label): Action => Action::make('days'.$days)
                    ->label($label)
                    ->icon($days === $this->days ? Heroicon::Check : null)
                    ->url(static::getUrl(['days' => $days, 'compare' => $this->compare])),
                array_keys(self::DAY_LABELS),
                self::DAY_LABELS,
            ))
                ->label('بازه: '.self::DAY_LABELS[$this->days])
                ->icon(Heroicon::OutlinedCalendarDays)
                ->button()
                ->color('gray'),
            ActionGroup::make([
                Action::make('comparePrevious')
                    ->label('دورهٔ قبل')
                    ->icon($this->compare === SearchConsoleSnapshot::COMPARE_PREVIOUS ? Heroicon::Check : null)
                    ->url(static::getUrl(['days' => $this->days, 'compare' => SearchConsoleSnapshot::COMPARE_PREVIOUS])),
                Action::make('compareYear')
                    ->label('همین بازه در سال قبل')
                    ->icon($this->compare === SearchConsoleSnapshot::COMPARE_YEAR ? Heroicon::Check : null)
                    ->url(static::getUrl(['days' => $this->days, 'compare' => SearchConsoleSnapshot::COMPARE_YEAR])),
            ])
                ->label('مقایسه با: '.($this->compare === SearchConsoleSnapshot::COMPARE_YEAR ? 'سال قبل' : 'دورهٔ قبل'))
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->button()
                ->color('gray'),
            Action::make('downloadCsv')
                ->label('دانلود CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn (): bool => $this->snapshot() !== null)
                ->action(fn (): StreamedResponse => $this->downloadCsv()),
            Action::make('refresh')
                ->label('به‌روزرسانی از گوگل')
                ->icon(Heroicon::OutlinedArrowPath)
                // A refresh stuck longer than STUCK_MINUTES can be replaced.
                ->disabled(fn (): bool => $this->unfinished()?->getCreatedAt()?->gt(now()->subMinutes(RequestSearchConsoleRefresh::STUCK_MINUTES)) ?? false)
                ->action(function (RequestSearchConsoleRefresh $requestRefresh): void {
                    $admin = Filament::auth()->user();
                    $requestRefresh($this->days, $this->compare, $admin instanceof AdminUser ? $admin : null);
                    Notification::make()->success()->title('دریافت داده از گوگل شروع شد.')->body('چند دقیقه طول می‌کشد؛ صفحه خودش به‌روز می‌شود.')->send();
                }),
        ];
    }

    /**
     * A chart of SearchConsoleCharts, half the width unless `full`.
     */
    protected function chart(string $chart, bool $full = false): WidgetConfiguration
    {
        return SearchConsoleChart::make(['chart' => $chart, 'span' => $full ? 'full' : 1]);
    }

    /**
     * The figures of a compared row (SearchConsole::merge()): this period, the comparison period and the change.
     *
     * @return list<TextColumn>
     */
    protected function comparedColumns(): array
    {
        $number = fn (?int $state): string => SearchConsoleFormat::number($state);
        $change = fn (?int $state): string => SearchConsoleFormat::change($state);
        $tone = fn (?int $state): ?string => $state === null || $state === 0 ? null : ($state > 0 ? 'success' : 'danger');

        return [
            TextColumn::make('clicks_after')->label('کلیک')->sortable()->formatStateUsing($number),
            TextColumn::make('clicks_before')->label('کلیک قبل')->sortable()->formatStateUsing($number)->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('clicks_change')->label('تغییر کلیک')->sortable()->formatStateUsing($change)->color($tone),
            TextColumn::make('impressions_after')->label('نمایش')->sortable()->formatStateUsing($number),
            TextColumn::make('impressions_before')->label('نمایش قبل')->sortable()->formatStateUsing($number)->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('impressions_change')->label('تغییر نمایش')->sortable()->formatStateUsing($change)->color($tone),
            TextColumn::make('ctr_after')->label('CTR')->sortable()->formatStateUsing(fn (float|int|null $state): string => SearchConsoleFormat::percent($state)),
            TextColumn::make('position_after')->label('جایگاه')->sortable()->formatStateUsing(fn (float|int|null $state): string => SearchConsoleFormat::position($state)),
            TextColumn::make('position_before')->label('جایگاه قبل')->sortable()->formatStateUsing(fn (float|int|null $state): string => SearchConsoleFormat::position($state))->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('position_change')->label('تغییر جایگاه')->sortable()
                ->formatStateUsing(fn (float|int|null $state): string => SearchConsoleFormat::change($state, 1))
                ->color(fn (float|int|null $state): ?string => $state === null || (float) $state === 0.0 ? null : ($state < 0 ? 'success' : 'danger')),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    protected function paginate(?string $search, ?string $sortColumn, ?string $sortDirection, int $page, int $perPage, array $filters): LengthAwarePaginator
    {
        $snapshot = $this->snapshot();
        $rows = $snapshot === null ? [] : $this->filterRows($this->rawRows($snapshot), $filters);

        if (filled($search)) {
            $needle = mb_strtolower(trim((string) $search));
            $rows = array_values(array_filter($rows, fn (array $row): bool => array_any(
                $this->searchableKeys(),
                fn (string $key): bool => str_contains(mb_strtolower((string) ($row[$key] ?? '')), $needle),
            )));
        }

        if (blank($sortColumn)) {
            $sortColumn = $this->getTable()->getDefaultSortColumn();
            $sortDirection = $this->getTable()->getDefaultSortDirection();
        }

        if (filled($sortColumn)) {
            usort($rows, fn (array $a, array $b): int => ($a[$sortColumn] ?? null) <=> ($b[$sortColumn] ?? null));

            if ($sortDirection === 'desc') {
                $rows = array_reverse($rows);
            }
        }

        $perPage = max(1, $perPage);

        return new LengthAwarePaginator(array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page);
    }

    /**
     * Narrows the raw rows by the table's filters; pages with filters override it.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    protected function filterRows(array $rows, array $filters): array
    {
        return $rows;
    }

    private function downloadCsv(): StreamedResponse
    {
        $snapshot = $this->snapshot();
        $rows = $snapshot === null ? [] : $this->rawRows($snapshot);
        $name = 'search-console-'.static::getSlug().'-'.($snapshot?->getPeriod()->end->toDateString() ?? 'empty').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            // A byte-order mark, so Excel reads the Persian text as UTF-8.
            fwrite($out, "\xEF\xBB\xBF");

            if ($rows !== []) {
                fputcsv($out, array_keys($rows[0]), escape: '');
            }

            foreach ($rows as $row) {
                fputcsv($out, array_map(fn (mixed $value): string => is_array($value) ? implode(' ', array_map(strval(...), $value)) : (string) (is_bool($value) ? (int) $value : $value), $row), escape: '');
            }

            fclose($out);
        }, str_replace('/', '-', $name), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
