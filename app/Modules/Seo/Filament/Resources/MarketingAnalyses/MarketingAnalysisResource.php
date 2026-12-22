<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\MarketingAnalyses;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\Resources\MarketingAnalyses\Pages\ListMarketingAnalyses;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * «تحلیل‌ها» in the marketing panel: every saved run of every marketing skill, newest first. A row opens the run on
 * its skill's page. Runs of one hutana-marketing-pipeline pass share a run key and can be filtered together. Nothing
 * here is edited or deleted.
 */
final class MarketingAnalysisResource extends Resource
{
    protected static ?string $model = MarketingAnalysis::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_REPORTS;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'marketing/analyses';

    protected static ?string $modelLabel = 'تحلیل';

    protected static ?string $pluralModelLabel = 'تحلیل‌ها';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(MarketingAnalysis::COLUMN_ID, 'desc')
            ->description('هر بار که یک مهارت بازاریابی اجرا می‌شود، نتیجه‌اش اینجا ذخیره می‌شود. با کلیک روی هر ردیف، همان اجرا در صفحهٔ مهارتش با نمودار و جدول باز می‌شود.')
            ->recordUrl(fn (MarketingAnalysis $record): string => url('/admin/'.$record->getSkill()->slug()).'?analysis='.$record->getId())
            ->columns([
                IdColumn::make(searchable: true),
                TextColumn::make(MarketingAnalysis::COLUMN_SKILL)->label('مهارت')->badge()
                    ->formatStateUsing(fn (MarketingSkill $state): string => $state->label()),
                TextColumn::make(MarketingAnalysis::COLUMN_TITLE)->label('عنوان')->wrap()->searchable()
                    ->description(fn (MarketingAnalysis $record): string => str($record->getSummary())->limit(160)->toString()),
                TextColumn::make(MarketingAnalysis::COLUMN_FINDINGS_COUNT)->label('یافته')
                    ->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state)),
                TextColumn::make('suggestions_count')->label('پیشنهاد')->counts('suggestions')
                    ->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state)),
                TextColumn::make(MarketingAnalysis::COLUMN_GAPS)->label('منبع ناموجود')
                    ->getStateUsing(fn (MarketingAnalysis $record): string => implode('، ', array_column($record->getGaps(), 'source')))
                    ->placeholder('—')->wrap()->toggleable(),
                TextColumn::make(MarketingAnalysis::COLUMN_RUN_KEY)->label('اجرای کامل')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(MarketingAnalysis::COLUMN_CREATED_AT)->label('زمان اجرا')->jalaliDateTime()->sortable(), // @phpstan-ignore method.notFound (macro)
            ])
            ->filters([
                SelectFilter::make(MarketingAnalysis::COLUMN_SKILL)->label('مهارت')->options(MarketingSkill::options()),
                SelectFilter::make(MarketingAnalysis::COLUMN_RUN_KEY)->label('اجرای کامل')
                    ->options(fn (): array => MarketingAnalysis::query()->whereNotNull(MarketingAnalysis::COLUMN_RUN_KEY)->latest(MarketingAnalysis::COLUMN_ID)->limit(30)->pluck(MarketingAnalysis::COLUMN_RUN_KEY, MarketingAnalysis::COLUMN_RUN_KEY)->all()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMarketingAnalyses::route('/')];
    }
}
