<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\GuideSuggestions;

use App\Modules\Seo\Enums\MarketingSuggestionFixer;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Filament\Resources\GuideSuggestions\Pages\ManageGuideSuggestions;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\MarketingSuggestionResource;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * «پیشنهاد راهنماها» under «محتوا و راهنماها» (owner, 2026-12-14): the marketing suggestions that hutana-guide-content
 * writes, one guide page each, with the same columns, filters and status actions as «پیشنهادها». Access follows
 * MarketingSuggestionPolicy. Nothing here changes the site.
 */
final class GuideSuggestionResource extends Resource
{
    protected static ?string $model = MarketingSuggestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_CONTENT;

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'marketing/guide-suggestions';

    protected static ?string $modelLabel = 'پیشنهاد راهنما';

    protected static ?string $pluralModelLabel = 'پیشنهاد راهنماها';

    /**
     * @return Builder<MarketingSuggestion>
     */
    public static function getEloquentQuery(): Builder
    {
        return MarketingSuggestion::query()->where(MarketingSuggestion::COLUMN_FIXER, MarketingSuggestionFixer::GuideContent);
    }

    public static function getNavigationBadge(): ?string
    {
        $proposed = self::getEloquentQuery()->where(MarketingSuggestion::COLUMN_STATUS, MarketingSuggestionStatus::Proposed)->count();

        return $proposed === 0 ? null : PersianDigits::toPersian($proposed);
    }

    public static function table(Table $table): Table
    {
        return MarketingSuggestionResource::table($table)
            ->description('راهنماهایی که مهارت hutana-guide-content پیشنهاد داده است. مدیر صفحهٔ هر راهنما را با همین عنوان و نشانی، غیرفعال، در «صفحه‌های ثابت» می‌سازد؛ بعد در Claude Code بنویسید /hutana-guide-content و شمارهٔ (#) پیشنهاد را بدهید تا متن نوشته و پس از تأیید شما ثبت شود. انتشار صفحه با مدیر است، پس از بازبینی داروساز.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageGuideSuggestions::route('/')];
    }
}
