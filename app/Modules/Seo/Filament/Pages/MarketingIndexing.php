<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Jobs\BuildSearchConsoleSnapshot;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\SearchConsole;
use App\Modules\Seo\Mcp\Support\SearchConsoleInsights;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\SearchConsoleFindings;
use App\Modules\Seo\Support\SearchConsoleGuide;
use App\Modules\Shared\Support\JalaliDate;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «ایندکس و نقشهٔ سایت» of the marketing panel: Google's own index view (URL Inspection) of the pages that matter most
 * and the sitemaps submitted in Search Console, with pages not indexed, canonical mismatches, robots.txt blocks, fetch
 * errors and pages not crawled lately. «بررسی یک نشانی» asks Google about any single page right away.
 */
final class MarketingIndexing extends SearchConsolePage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'ایندکس و نقشهٔ سایت';

    protected static ?string $title = 'ایندکس و نقشهٔ سایت';

    protected static ?string $slug = 'marketing/indexing';

    protected function charts(): array
    {
        return [
            $this->chart('coverage'),
            $this->chart('sitemap_urls'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'indexing';
    }

    protected function guide(): array
    {
        return SearchConsoleGuide::indexing();
    }

    protected function findings(SearchConsoleFindings $findings, SearchConsoleSnapshot $snapshot): array
    {
        return $findings->indexing($snapshot);
    }

    protected function rawRows(SearchConsoleSnapshot $snapshot): array
    {
        return array_map(fn (array $row): array => [
            'path' => $row['path'],
            'type' => $row['type'] ?? 'other',
            'verdict' => $row['verdict'] ?? (isset($row['error']) ? 'ERROR' : null),
            'coverage_state' => $row['coverage_state'] ?? ($row['error'] ?? null),
            'indexing_state' => $row['indexing_state'] ?? null,
            'robots_txt_state' => $row['robots_txt_state'] ?? null,
            'page_fetch_state' => $row['page_fetch_state'] ?? null,
            'canonical_mismatch' => (bool) ($row['canonical_mismatch'] ?? false),
            'google_canonical' => $row['google_canonical'] ?? null,
            'user_canonical' => $row['user_canonical'] ?? null,
            'last_crawl_time' => $row['last_crawl_time'] ?? null,
            'crawled_as' => $row['crawled_as'] ?? null,
            'rich_results_verdict' => $row['rich_results_verdict'] ?? null,
            'url' => $row['url'],
        ], $snapshot->dataset('inspections'));
    }

    protected function filterRows(array $rows, array $filters): array
    {
        $verdict = $filters['verdict']['value'] ?? null;

        return blank($verdict) ? $rows : array_values(array_filter($rows, fn (array $row): bool => $verdict === 'PASS' ? $row['verdict'] === 'PASS' : $row['verdict'] !== 'PASS'));
    }

    protected function searchableKeys(): array
    {
        return ['path', 'coverage_state', 'google_canonical'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label('صفحه')->wrap()->url(fn (array $record): string => (string) $record['url'], shouldOpenInNewTab: true),
                TextColumn::make('verdict')->label('نتیجه')->badge()->sortable()
                    ->color(fn (?string $state): string => match ($state) {
                        'PASS' => 'success',
                        'NEUTRAL' => 'gray',
                        default => 'danger',
                    }),
                TextColumn::make('coverage_state')->label('وضعیت پوشش')->wrap()->sortable(),
                TextColumn::make('indexing_state')->label('اجازهٔ ایندکس')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('robots_txt_state')->label('robots.txt')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('page_fetch_state')->label('دریافت صفحه')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('canonical_mismatch')->label('canonical متفاوت')->boolean()->trueColor('danger')->falseColor('success'),
                TextColumn::make('google_canonical')->label('canonical گوگل')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_crawl_time')->label('آخرین خزش')->sortable()
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : JalaliDate::display(CarbonImmutable::parse($state), 'j F Y')),
                TextColumn::make('crawled_as')->label('خزنده')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rich_results_verdict')->label('نتیجهٔ غنی')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('verdict')->label('ایندکس')->options(['PASS' => 'ایندکس‌شده', 'other' => 'ایندکس‌نشده یا خطا']),
            ])
            ->defaultSort('verdict');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('inspectUrl')
                ->label('بررسی یک نشانی')
                ->icon(Heroicon::OutlinedMagnifyingGlassCircle)
                ->color('gray')
                ->schema([
                    TextInput::make('path')->label('نشانی صفحه')->placeholder('/products/…')->required()->maxLength(500)
                        ->helperText('مسیر صفحه در هوتانا یا نشانی کامل آن. گوگل روزانه حدود ۲٬۰۰۰ بررسی اجازه می‌دهد.'),
                ])
                ->action(function (array $data, SearchConsole $searchConsole, SearchConsoleInsights $insights): void {
                    $path = AppPageRenderer::path((string) $data['path']);

                    try {
                        $result = $insights->inspectionSummary($searchConsole->fresh()->inspect($searchConsole->url($path)));
                    } catch (SeoProposalRefused $refused) {
                        Notification::make()->danger()->title('گوگل پاسخ نداد')->body(BuildSearchConsoleSnapshot::reason($refused))->send();

                        return;
                    }

                    Notification::make()
                        ->color($result['verdict'] === 'PASS' ? 'success' : 'warning')
                        ->icon($result['verdict'] === 'PASS' ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationTriangle)
                        ->title($path.': '.($result['coverage_state'] ?? $result['verdict'] ?? 'نامشخص'))
                        ->body(implode("\n", array_filter([
                            'canonical گوگل: '.($result['google_canonical'] ?? '—'),
                            $result['canonical_mismatch'] ? 'با canonical ما فرق دارد: '.$result['user_canonical'] : null,
                            'آخرین خزش: '.($result['last_crawl_time'] === null ? '—' : JalaliDate::display(CarbonImmutable::parse($result['last_crawl_time']), 'j F Y')),
                            'robots.txt: '.($result['robots_txt_state'] ?? '—').' · دریافت: '.($result['page_fetch_state'] ?? '—'),
                        ])))
                        ->persistent()
                        ->send();
                }),
            ...parent::getHeaderActions(),
        ];
    }
}
