<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\RequestAnalyticsRefresh;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\Widgets\AnalyticsChart;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsGuide;
use App\Modules\Seo\Support\MarketingDataSources;
use App\Modules\Seo\Support\SearchConsoleFormat;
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
 * A GA4 page of the marketing panel («بازاریابی», owner 2026-12-19): the latest ready GA4 snapshot for the chosen period
 * and comparison, with its charts on top (each with a heading and a one-line description), its guide behind «راهنما»,
 * then «تحلیل» (AnalyticsFindings) and «داده خام» (the snapshot's rows, searchable, sortable and downloadable as CSV).
 * «به‌روزرسانی از گوگل» queues a fresh fetch; the page polls until it is done and then reloads with the new data. Each
 * page is its own Shield permission (View:AnalyticsOverview, …).
 */
abstract class AnalyticsPage extends Page implements HasTable
{
    use HasPageGuide;
    use HasPageShield;
    use InteractsWithTable;

    public const array DAY_LABELS = [7 => '۷ روز', 28 => '۲۸ روز', 90 => '۳ ماه', 180 => '۶ ماه', 365 => '۱ سال'];

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_ANALYTICS;

    #[Url]
    public int $days = 28;

    #[Url]
    public string $compare = AnalyticsSnapshot::COMPARE_PREVIOUS;

    /**
     * The charts on top of the page, as AnalyticsChart (or other widget) configurations.
     *
     * @return list<WidgetConfiguration>
     */
    abstract protected function charts(): array;

    /**
     * @return list<array{level: string, title: string, detail: string, items: list<string>, action: string|null}>
     */
    abstract protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array;

    /**
     * The «راهنما» panel: what the page is for, its charts and its words (AnalyticsGuide).
     *
     * @return array{intro: string, charts: array<string, string>, terms: list<string>}
     */
    abstract protected function guide(): array;

    /**
     * Which GA4 page this is, for where its data comes from (MarketingDataSources::googleAnalytics()).
     *
     * @return 'overview'|'acquisition'|'pages'|'products'|'funnel'|'events'|'audience'|'behavior'
     */
    abstract protected function dataSourceKey(): string;

    /**
     * The «داده خام» rows of the snapshot, each a flat array.
     *
     * @return list<array<string, mixed>>
     */
    abstract protected function rawRows(AnalyticsSnapshot $snapshot): array;

    /**
     * The «داده خام» table's columns, filters, labels and description.
     */
    abstract protected function rawTable(Table $table): Table;

    /**
     * The keys of a raw row to search in.
     *
     * @return list<string>
     */
    abstract protected function searchableKeys(): array;

    /**
     * @return array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        $guide = $this->guide();

        return [
            'intro' => $guide['intro'],
            ...MarketingDataSources::googleAnalytics($this->dataSourceKey()),
            'sections' => [
                'نمودارها' => $guide['charts'],
                'دو زبانهٔ پایین صفحه' => [
                    'تحلیل' => 'نکته‌ها و کارهای پیشنهادی به زبان ساده؛ قرمز «فوری»، نارنجی «فرصت»، سبز «خوب» و آبی «نکته».',
                    'دادهٔ خام' => 'همان عددهای GA4 بدون تغییر، با جستجو، مرتب‌سازی، فیلتر و دانلود CSV.',
                ],
                'دکمه‌های بالای صفحه' => [
                    'بازه' => 'چند روز گذشته (تا دیروز) را ببینید: ۷ روز، ۲۸ روز، ۳ ماه، ۶ ماه یا یک سال.',
                    'مقایسه با' => 'همان تعداد روز درست قبل، یا همین روزها در سال قبل.',
                    'به‌روزرسانی از گوگل' => 'همین حالا دادهٔ تازه را از GA4 بگیرید؛ برای همهٔ صفحه‌های گوگل آنالیتیکس با همین بازه و مقایسه.',
                ],
            ],
            'terms' => array_intersect_key(AnalyticsGuide::TERMS, array_flip($guide['terms'])),
        ];
    }

    public function mount(): void
    {
        if (! array_key_exists($this->days, self::DAY_LABELS)) {
            $this->days = 28;
        }

        if (! in_array($this->compare, [AnalyticsSnapshot::COMPARE_PREVIOUS, AnalyticsSnapshot::COMPARE_YEAR], true)) {
            $this->compare = AnalyticsSnapshot::COMPARE_PREVIOUS;
        }
    }

    public function snapshot(): ?AnalyticsSnapshot
    {
        return once(fn (): ?AnalyticsSnapshot => AnalyticsSnapshot::latestReady($this->days, $this->compare));
    }

    public function unfinished(): ?AnalyticsSnapshot
    {
        return AnalyticsSnapshot::unfinished($this->days, $this->compare);
    }

    /**
     * The last refresh that failed after the shown snapshot, to say why the data is older than asked.
     */
    public function lastFailure(): ?AnalyticsSnapshot
    {
        return AnalyticsSnapshot::query()
            ->where(AnalyticsSnapshot::COLUMN_DAYS, $this->days)
            ->where(AnalyticsSnapshot::COLUMN_COMPARE_TO, $this->compare)
            ->where(AnalyticsSnapshot::COLUMN_STATUS, SearchConsoleSnapshotStatus::Failed)
            ->where(AnalyticsSnapshot::COLUMN_ID, '>', $this->snapshot()?->getId() ?? 0)
            ->latest(AnalyticsSnapshot::COLUMN_ID)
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
            // The page's action modals render here, above the tabs (as SearchConsolePage::content()).
            View::make('seo::filament.analytics-status')->viewData(fn (): array => [
                'snapshot' => $snapshot,
                'unfinished' => $this->unfinished(),
                'failure' => $this->lastFailure(),
                'actionModals' => $this->generateActionModalsHtml(),
                'sourceName' => 'داده‌های گوگل آنالیتیکس',
                'sourceLabel' => 'دادهٔ GA4 (پراپرتی '.$snapshot?->getProperty().')',
                'note' => 'بازه تا دیروز است؛ GA4 ارقام را تا ۴۸ ساعت کامل می‌کند. مبلغ‌ها تومان‌اند.',
            ]),
            Grid::make(2)
                ->visible($snapshot !== null)
                ->schema(fn (): array => $snapshot === null ? [] : $this->getWidgetsSchemaComponents($this->charts())),
            Tabs::make('analytics')
                ->visible($snapshot !== null)
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('تحلیل')
                        ->icon(Heroicon::OutlinedLightBulb)
                        ->schema([View::make('seo::filament.search-console-findings')->viewData(fn (): array => [
                            'findings' => $snapshot === null ? [] : $this->findings(app(AnalyticsFindings::class), $snapshot),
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
                    ->icon($this->compare === AnalyticsSnapshot::COMPARE_PREVIOUS ? Heroicon::Check : null)
                    ->url(static::getUrl(['days' => $this->days, 'compare' => AnalyticsSnapshot::COMPARE_PREVIOUS])),
                Action::make('compareYear')
                    ->label('همین بازه در سال قبل')
                    ->icon($this->compare === AnalyticsSnapshot::COMPARE_YEAR ? Heroicon::Check : null)
                    ->url(static::getUrl(['days' => $this->days, 'compare' => AnalyticsSnapshot::COMPARE_YEAR])),
            ])
                ->label('مقایسه با: '.($this->compare === AnalyticsSnapshot::COMPARE_YEAR ? 'سال قبل' : 'دورهٔ قبل'))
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
                ->disabled(fn (): bool => $this->unfinished()?->getCreatedAt()?->gt(now()->subMinutes(RequestAnalyticsRefresh::STUCK_MINUTES)) ?? false)
                ->action(function (RequestAnalyticsRefresh $requestRefresh): void {
                    $admin = Filament::auth()->user();
                    $requestRefresh($this->days, $this->compare, $admin instanceof AdminUser ? $admin : null);
                    Notification::make()->success()->title('دریافت داده از گوگل آنالیتیکس شروع شد.')->body('یکی دو دقیقه طول می‌کشد؛ صفحه خودش به‌روز می‌شود.')->send();
                }),
        ];
    }

    /**
     * A chart of AnalyticsCharts, half the width unless `full`.
     */
    protected function chart(string $chart, bool $full = false): WidgetConfiguration
    {
        return AnalyticsChart::make(['chart' => $chart, 'span' => $full ? 'full' : 1]);
    }

    /**
     * A count column with Persian digits.
     */
    protected function countColumn(string $name, string $label, bool $hidden = false): TextColumn
    {
        return TextColumn::make($name)->label($label)->sortable()->formatStateUsing(fn (int|float|null $state): string => SearchConsoleFormat::number($state))->toggleable(isToggledHiddenByDefault: $hidden);
    }

    /**
     * A rate column (0–1) as a percentage.
     */
    protected function rateColumn(string $name, string $label, bool $hidden = false): TextColumn
    {
        return TextColumn::make($name)->label($label)->sortable()->formatStateUsing(fn (int|float|null $state): string => $state === null ? '—' : SearchConsoleFormat::percent($state))->toggleable(isToggledHiddenByDefault: $hidden);
    }

    /**
     * An amount column in toman.
     */
    protected function tomanColumn(string $name, string $label, bool $hidden = false): TextColumn
    {
        return TextColumn::make($name)->label($label)->sortable()->formatStateUsing(fn (int|float|null $state): string => SearchConsoleFormat::number($state))->toggleable(isToggledHiddenByDefault: $hidden);
    }

    /**
     * A change column, green when it grew.
     */
    protected function changeColumn(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)->label($label)->sortable()
            ->formatStateUsing(fn (int|float|null $state): string => SearchConsoleFormat::change($state))
            ->color(fn (int|float|null $state): ?string => $state === null || (float) $state === 0.0 ? null : ($state > 0 ? 'success' : 'danger'));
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
     * Narrows the raw rows by the table's `kind` filter, when the page has one; pages with other filters override it.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    protected function filterRows(array $rows, array $filters): array
    {
        $kind = $filters['kind']['value'] ?? null;

        return blank($kind) ? $rows : array_values(array_filter($rows, fn (array $row): bool => ($row['kind'] ?? null) === $kind));
    }

    private function downloadCsv(): StreamedResponse
    {
        $snapshot = $this->snapshot();
        $rows = $snapshot === null ? [] : $this->rawRows($snapshot);
        $name = 'google-analytics-'.static::getSlug().'-'.($snapshot?->getPeriod()->end->toDateString() ?? 'empty').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            // A byte-order mark, so Excel reads the Persian text as UTF-8.
            fwrite($out, "\xEF\xBB\xBF");
            $columns = array_keys(array_merge(...array_map(fn (array $row): array => $row, $rows ?: [[]])));

            if ($columns !== []) {
                fputcsv($out, $columns, escape: '');
            }

            foreach ($rows as $row) {
                fputcsv($out, array_map(fn (string $column): string => is_array($row[$column] ?? null) ? implode(' ', array_map(strval(...), $row[$column])) : (string) ($row[$column] ?? ''), $columns), escape: '');
            }

            fclose($out);
        }, str_replace('/', '-', $name), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
