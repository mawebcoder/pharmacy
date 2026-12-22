<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\RequestTagManagerRefresh;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Filament\Concerns\HasPageGuide;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Filament\Widgets\TagManagerCoverageChart;
use App\Modules\Seo\Filament\Widgets\TagManagerStats;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Queries\TagManagerReport;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsGuide;
use App\Modules\Seo\Support\AnalyticsSiteEvents;
use App\Modules\Seo\Support\MarketingDataSources;
use App\Modules\Seo\Support\SearchConsoleFormat;
use App\Modules\Shared\Support\AdminNavigation;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use UnitEnum;

/**
 * «کانتینر زنده» (owner, 2026-12-19): the Google Tag Manager container as the latest «به‌روزرسانی از گوگل» read it:
 * the live version, the workspace's tags, triggers and variables, the version history, the unpublished changes, and for
 * each of the site's events which trigger and tag carry it to GA4 and how many GA4 received. Read-only towards GTM;
 * changes are made in the GTM interface. Its own Shield permission (View:TagManagerContainer).
 */
final class TagManagerContainer extends Page implements HasTable
{
    use HasPageGuide;
    use HasPageShield;
    use InteractsWithTable;

    private const array KINDS = [
        'event' => 'رویداد سایت', 'tag' => 'تگ', 'trigger' => 'تریگر', 'variable' => 'متغیر', 'version' => 'نسخه', 'unpublished' => 'تغییر منتشرنشده',
    ];

    private const array STATUS_LABELS = [
        'ok' => 'تگ دارد و رسیده', 'not_received' => 'تگ دارد، هنوز نرسیده', 'unknown' => 'تگ دارد', 'no_tag' => 'بدون تگ', 'live' => 'فعال', 'paused' => 'متوقف',
    ];

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_TAG_MANAGER;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCubeTransparent;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'کانتینر زنده';

    protected static ?string $title = 'کانتینر زندهٔ تگ منیجر';

    protected static ?string $slug = 'marketing/tag-manager/live';

    public function snapshot(): ?TagManagerSnapshot
    {
        return once(fn (): ?TagManagerSnapshot => TagManagerSnapshot::latestReady());
    }

    public function unfinished(): ?TagManagerSnapshot
    {
        return TagManagerSnapshot::unfinished();
    }

    /**
     * The last refresh that failed after the shown snapshot, to say why the data is older than asked.
     */
    public function lastFailure(): ?TagManagerSnapshot
    {
        return TagManagerSnapshot::query()
            ->where(TagManagerSnapshot::COLUMN_STATUS, SearchConsoleSnapshotStatus::Failed)
            ->where(TagManagerSnapshot::COLUMN_ID, '>', $this->snapshot()?->getId() ?? 0)
            ->latest(TagManagerSnapshot::COLUMN_ID)
            ->first();
    }

    /**
     * Polled every few seconds while a refresh runs: reloads the page once it is done.
     */
    public function checkRefresh(): void
    {
        if ($this->unfinished() === null) {
            $this->redirect(self::getUrl(), navigate: true);
        }
    }

    public function getSubheading(): ?string
    {
        $snapshot = $this->snapshot();

        return $snapshot === null ? null : 'کانتینر '.$snapshot->getContainer().'، فضای کاری '.basename((string) ($snapshot->getData()['workspace'] ?? ''));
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
            View::make('seo::filament.analytics-status')->viewData(fn (): array => [
                'snapshot' => $snapshot,
                'unfinished' => $this->unfinished(),
                'failure' => $this->lastFailure(),
                'actionModals' => $this->generateActionModalsHtml(),
                'sourceName' => 'کانتینر تگ منیجر',
                'sourceLabel' => 'کانتینر '.$snapshot?->getContainer(),
                'note' => 'تعداد رسیده‌ها از آخرین دادهٔ ۲۸ روزهٔ گوگل آنالیتیکس است. این صفحه چیزی را در GTM تغییر نمی‌دهد.',
            ]),
            Grid::make(2)
                ->visible($snapshot !== null)
                ->schema(fn (): array => $snapshot === null ? [] : $this->getWidgetsSchemaComponents([TagManagerStats::make(), TagManagerCoverageChart::make()])),
            Tabs::make('tag-manager')
                ->visible($snapshot !== null)
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make('تحلیل')
                        ->icon(Heroicon::OutlinedLightBulb)
                        ->schema([View::make('seo::filament.search-console-findings')->viewData(fn (): array => [
                            'findings' => $snapshot === null ? [] : app(AnalyticsFindings::class)->tagManager($snapshot, $this->analytics()),
                        ])]),
                    Tab::make('داده خام')
                        ->icon(Heroicon::OutlinedTableCells)
                        ->schema([EmbeddedTable::make()]),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('محتوای کانتینر')
            ->description('«رویداد سایت»: هر ۱۷ رویداد سایت با تریگر و تگی که آن را می‌فرستد و تعداد رسیده به GA4. «تگ»: نوع، نام رویدادی که می‌فرستد، پارامترها و تریگرها. «تریگر»: نوع تطبیق و نام رویداد. «متغیر»: کلید dataLayer. «نسخه»: تاریخچهٔ انتشار. «تغییر منتشرنشده»: آنچه در فضای کاری هست و هنوز زنده نیست. پیش‌فرض رویدادهای سایت است؛ نوع را از فیلتر عوض کنید.')
            ->records(fn (?string $search, int|string $page, int|string $recordsPerPage, ?array $filters): LengthAwarePaginator => $this->paginate($search, (int) $page, (int) $recordsPerPage, $filters ?? []))
            ->columns([
                TextColumn::make('name')->label('نام')->wrap()->fontFamily(fn (array $record): ?string => in_array($record['kind'], ['event', 'trigger'], true) ? 'mono' : null),
                TextColumn::make('kind')->label('نوع')->badge()->formatStateUsing(fn (string $state): string => self::KINDS[$state] ?? $state)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('type')->label('گونه')->wrap(),
                TextColumn::make('detail')->label('جزئیات')->wrap(),
                TextColumn::make('links')->label('وصل به')->wrap(),
                TextColumn::make('count')->label('رسیده به GA4')->formatStateUsing(fn (?int $state): string => SearchConsoleFormat::number($state)),
                TextColumn::make('status')->label('وضعیت')->badge()
                    ->formatStateUsing(fn (?string $state): string => self::STATUS_LABELS[(string) $state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'ok', 'live' => 'success',
                        'no_tag' => 'danger',
                        'paused', 'not_received' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([SelectFilter::make('kind')->label('نوع')->options(self::KINDS)->default('event')])
            ->searchable()
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateHeading('ردیفی نیست.');
    }

    /**
     * @return array{intro: string, source?: array<string, string>, fields?: list<array{label: string, name: string, origin: string, meaning: string}>, usage?: array<string, string>, sections: array<string, array<string, string>>, terms: array<string, string>}
     */
    protected function pageGuide(): array
    {
        $guide = AnalyticsGuide::tagManager();

        return [
            'intro' => $guide['intro'],
            ...MarketingDataSources::tagManager(),
            'sections' => [
                'نمودارها و کارت‌ها' => $guide['charts'],
                'دو زبانهٔ پایین صفحه' => [
                    'تحلیل' => 'رویدادهای بی‌تگ، تگ‌های متوقف و تغییرهای منتشرنشده به زبان ساده.',
                    'دادهٔ خام' => 'همهٔ تگ‌ها، تریگرها، متغیرها، نسخه‌ها و پوشش رویدادها، با جستجو و فیلتر.',
                ],
            ],
            'terms' => array_intersect_key(AnalyticsGuide::TERMS, array_flip($guide['terms'])),
        ];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->guideAction(),
            Action::make('openGtm')
                ->label('باز کردن GTM')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url('https://tagmanager.google.com/', shouldOpenInNewTab: true),
            Action::make('refresh')
                ->label('به‌روزرسانی از گوگل')
                ->icon(Heroicon::OutlinedArrowPath)
                ->disabled(fn (): bool => $this->unfinished()?->getCreatedAt()?->gt(now()->subMinutes(RequestTagManagerRefresh::STUCK_MINUTES)) ?? false)
                ->action(function (RequestTagManagerRefresh $requestRefresh): void {
                    $admin = Filament::auth()->user();
                    $requestRefresh($admin instanceof AdminUser ? $admin : null);
                    Notification::make()->success()->title('خواندن کانتینر تگ منیجر شروع شد.')->body('چند ثانیه طول می‌کشد؛ صفحه خودش به‌روز می‌شود.')->send();
                }),
        ];
    }

    private function analytics(): ?AnalyticsSnapshot
    {
        return once(fn (): ?AnalyticsSnapshot => AnalyticsSnapshot::latestReady(28, AnalyticsSnapshot::COMPARE_PREVIOUS));
    }

    /**
     * Every row of the container, one kind at a time.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(TagManagerSnapshot $snapshot): array
    {
        $row = fn (string $kind, string $name, string $type = '', string $detail = '', string $links = '', ?int $count = null, ?string $status = null): array => compact('kind', 'name', 'type', 'detail', 'links', 'count', 'status');
        $type = fn (string $type): string => TagManagerReport::TYPE_LABELS[$type] ?? $type;
        $liveId = (string) ($snapshot->getData()['live_version']['container_version_id'] ?? '');

        return [
            ...array_map(fn (array $coverage): array => $row(
                'event',
                $coverage['event'],
                $coverage['label'].' · '.(AnalyticsSiteEvents::STAGE_LABELS[$coverage['stage']] ?? $coverage['stage']),
                $coverage['triggers'] === [] ? 'هیچ تریگری' : 'تریگر: '.implode('، ', $coverage['triggers']),
                $coverage['tags'] === [] ? '—' : implode('، ', $coverage['tags']),
                $coverage['ga4_events'],
                $coverage['status'],
            ), TagManagerReport::coverage($snapshot, $this->analytics())),
            ...array_map(fn (array $tag): array => $row(
                'tag',
                $tag['name'],
                $type($tag['type']),
                trim(($tag['event_name'] !== null ? 'رویداد: '.$tag['event_name'] : '').($tag['sends_ecommerce'] ? ' · دادهٔ فروشگاهی روشن' : '').($tag['parameters'] !== [] ? ' · '.implode('، ', $tag['parameters']) : ''), ' ·'),
                implode('، ', $tag['triggers']),
                null,
                $tag['paused'] ? 'paused' : 'live',
            ), $snapshot->dataset('tags')),
            ...array_map(fn (array $trigger): array => $row('trigger', $trigger['name'], $type($trigger['type']), $trigger['match'].' '.$trigger['value']), $snapshot->dataset('triggers')),
            ...array_map(fn (array $variable): array => $row('variable', $variable['name'], $type($variable['type']), $variable['key'] !== '' ? 'کلید dataLayer: '.$variable['key'] : ''), $snapshot->dataset('variables')),
            ...array_map(fn (array $version): array => $row(
                'version',
                'نسخهٔ '.$version['container_version_id'].($version['name'] !== '' ? ': '.$version['name'] : ''),
                $version['container_version_id'] === $liveId ? 'منتشرشده (زنده)' : '',
                SearchConsoleFormat::number($version['tags']).' تگ، '.SearchConsoleFormat::number($version['triggers']).' تریگر، '.SearchConsoleFormat::number($version['variables']).' متغیر',
            ), $snapshot->dataset('versions')),
            ...array_map(fn (array $change): array => $row('unpublished', $change['name'], $change['kind'], $change['change']), $snapshot->dataset('unpublished')),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginate(?string $search, int $page, int $perPage, array $filters): LengthAwarePaginator
    {
        $snapshot = $this->snapshot();
        $kind = array_key_exists('kind', $filters) ? ($filters['kind']['value'] ?? null) : 'event';
        $rows = $snapshot === null ? [] : array_values(array_filter($this->rows($snapshot), fn (array $row): bool => blank($kind) || $row['kind'] === $kind));

        if (filled($search)) {
            $needle = mb_strtolower(trim((string) $search));
            $rows = array_values(array_filter($rows, fn (array $row): bool => str_contains(mb_strtolower($row['name'].' '.$row['type'].' '.$row['detail'].' '.$row['links']), $needle)));
        }

        $perPage = max(1, $perPage);

        return new LengthAwarePaginator(array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page);
    }
}
