<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\AnalyticsEventProposals;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ChangeAnalyticsEventProposalStatus;
use App\Modules\Seo\Enums\AnalyticsEventStage;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Filament\Resources\AnalyticsEventProposals\Pages\ManageAnalyticsEventProposals;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * «پیشنهاد رویدادها» in the marketing panel (owner, 2026-12-10): the GA4 events hutana-analytics-events proposed, highest
 * priority first, each with its trigger, parameters, the question it answers and its status history. An admin with
 * Approve:AnalyticsEventProposal approves or dismisses them (ChangeAnalyticsEventProposalStatus, logged); approved
 * events are then built in the code by the skill, and marked applied once live. Nothing here changes the site.
 */
final class AnalyticsEventProposalResource extends Resource
{
    protected static ?string $model = AnalyticsEventProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCursorArrowRipple;

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_ANALYTICS;

    protected static ?int $navigationSort = 40;

    protected static ?string $slug = 'marketing/analytics-events';

    protected static ?string $modelLabel = 'پیشنهاد رویداد';

    protected static ?string $pluralModelLabel = 'پیشنهاد رویدادها';

    public static function getNavigationBadge(): ?string
    {
        $proposed = AnalyticsEventProposal::query()->where(AnalyticsEventProposal::COLUMN_STATUS, MarketingSuggestionStatus::Proposed)->count();

        return $proposed === 0 ? null : PersianDigits::toPersian($proposed);
    }

    public static function table(Table $table): Table
    {
        $levels = ['high' => 'زیاد', 'medium' => 'متوسط', 'low' => 'کم'];

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('analysis'))
            ->defaultSort(AnalyticsEventProposal::COLUMN_PRIORITY)
            ->description('رویدادهای Google Analytics که مهارت hutana-analytics-events پیشنهاد داده است. رویداد تأییدشده را همان مهارت در کد سایت پیاده می‌کند و پس از انتشار «اجراشده» می‌شود.')
            ->columns([
                IdColumn::make(searchable: true),
                TextColumn::make(AnalyticsEventProposal::COLUMN_PRIORITY)->label('اولویت')->sortable()->badge()
                    ->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state))
                    ->color(fn (int $state): string => match ($state) {
                        1 => 'danger',
                        2 => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make(AnalyticsEventProposal::COLUMN_EVENT_NAME)->label('رویداد')->searchable()->fontFamily('mono')
                    ->description(fn (AnalyticsEventProposal $record): string => str($record->getTrigger())->limit(120)->toString()),
                TextColumn::make(AnalyticsEventProposal::COLUMN_STAGE)->label('مرحله')->badge()
                    ->formatStateUsing(fn (AnalyticsEventStage $state): string => $state->label()),
                TextColumn::make(AnalyticsEventProposal::COLUMN_QUESTION)->label('پاسخ به پرسش')->wrap()->limit(160),
                IconColumn::make(AnalyticsEventProposal::COLUMN_IS_KEY_EVENT)->label('رویداد کلیدی')->boolean(),
                TextColumn::make(AnalyticsEventProposal::COLUMN_EFFORT)->label('زحمت')
                    ->formatStateUsing(fn (string $state): string => $levels[$state] ?? $state),
                TextColumn::make(AnalyticsEventProposal::COLUMN_STATUS)->label('وضعیت')->badge()
                    ->formatStateUsing(fn (MarketingSuggestionStatus $state): string => $state->label())
                    ->color(fn (MarketingSuggestionStatus $state): string => $state->color())
                    ->description(fn (AnalyticsEventProposal $record): ?string => $record->getStatusNote()),
                TextColumn::make(AnalyticsEventProposal::COLUMN_MARKETING_ANALYSIS_ID)->label('از اجرای')
                    ->formatStateUsing(fn (AnalyticsEventProposal $record): string => JalaliDate::display($record->getAnalysis()->getCreatedAt()))
                    ->url(fn (AnalyticsEventProposal $record): string => url('/admin/'.$record->getAnalysis()->getSkill()->slug()).'?analysis='.$record->getMarketingAnalysisId())
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make(AnalyticsEventProposal::COLUMN_STATUS)->label('وضعیت')->options(MarketingSuggestionStatus::options()),
                SelectFilter::make(AnalyticsEventProposal::COLUMN_STAGE)->label('مرحله')->options(AnalyticsEventStage::options()),
                SelectFilter::make(AnalyticsEventProposal::COLUMN_PRIORITY)->label('اولویت')->options([1 => '۱', 2 => '۲', 3 => '۳']),
                SelectFilter::make('analysis')->label('اجرا')->attribute(AnalyticsEventProposal::COLUMN_MARKETING_ANALYSIS_ID)
                    ->options(fn (): array => MarketingAnalysis::query()->latest(MarketingAnalysis::COLUMN_ID)->limit(50)->get()
                        ->mapWithKeys(fn (MarketingAnalysis $analysis): array => [$analysis->getId() => $analysis->getSkill()->label().' — '.JalaliDate::display($analysis->getCreatedAt())])->all()),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('جزئیات')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (AnalyticsEventProposal $record): string => $record->getEventName())
                    ->modalContent(fn (AnalyticsEventProposal $record) => view('seo::filament.analytics-event-proposal', ['proposal' => $record->load('history')]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن'),
                self::statusAction(MarketingSuggestionStatus::Approved, 'تأیید', Heroicon::OutlinedCheck, 'success'),
                self::statusAction(MarketingSuggestionStatus::Applied, 'اجراشده', Heroicon::OutlinedCheckBadge, 'success'),
                self::statusAction(MarketingSuggestionStatus::Dismissed, 'کنار گذاشتن', Heroicon::OutlinedXMark, 'danger'),
            ])
            ->toolbarActions([
                self::bulkStatusAction(MarketingSuggestionStatus::Approved, 'تأیید انتخاب‌شده‌ها', Heroicon::OutlinedCheck, 'success'),
                self::bulkStatusAction(MarketingSuggestionStatus::Dismissed, 'کنار گذاشتن انتخاب‌شده‌ها', Heroicon::OutlinedXMark, 'danger'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAnalyticsEventProposals::route('/')];
    }

    private static function statusAction(MarketingSuggestionStatus $status, string $label, Heroicon $icon, string $color): Action
    {
        return Action::make($status->value)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (AnalyticsEventProposal $record): bool => $record->getStatus()->canBecome($status) && self::mayReview())
            ->schema([Textarea::make('note')->label('یادداشت')->required()->maxLength(1000)->rows(3)])
            ->action(fn (AnalyticsEventProposal $record, array $data) => self::change(collect([$record]), $status, $data['note']));
    }

    private static function bulkStatusAction(MarketingSuggestionStatus $status, string $label, Heroicon $icon, string $color): BulkAction
    {
        return BulkAction::make($status->value.'Selected')
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (): bool => self::mayReview())
            ->schema([Textarea::make('note')->label('یادداشت')->required()->maxLength(1000)->rows(3)])
            ->action(fn (Collection $records, array $data) => self::change($records, $status, $data['note']))
            ->deselectRecordsAfterCompletion();
    }

    /**
     * @param  Collection<int, AnalyticsEventProposal>  $records
     */
    private static function change(Collection $records, MarketingSuggestionStatus $status, string $note): void
    {
        try {
            $changed = app(ChangeAnalyticsEventProposalStatus::class)(array_values($records->map(fn (AnalyticsEventProposal $record): int => $record->getId())->all()), $status, trim($note), 'admin', self::admin());
        } catch (MarketingRecordRefused $refused) {
            Notification::make()->title('انجام نشد')->body($refused->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title($status->label().': '.PersianDigits::toPersian(count($changed)))->success()->send();
    }

    private static function mayReview(): bool
    {
        return auth('admin')->user()?->can(ChangeAnalyticsEventProposalStatus::PERMISSION) ?? false;
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }
}
