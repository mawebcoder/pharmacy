<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\MarketingSuggestions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\AssignMarketingSuggestions;
use App\Modules\Seo\Actions\ChangeMarketingSuggestionStatus;
use App\Modules\Seo\Enums\MarketingArea;
use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Enums\MarketingSuggestionFixer;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages\ManageMarketingSuggestions;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * «پیشنهادها» in the marketing panel: what the marketing skills suggest, highest priority first, each showing the exact
 * name of the skill that suggested it, its #id, the skill that fixes it (fixer) and the admin responsible (owner,
 * 2026-12-12), and linked to the run and findings it comes from. The user gives the #id to the fixing skill. Statuses are bookkeeping: an admin with Approve:MarketingSuggestion approves or
 * dismisses a suggestion, makes the change itself in the panel, then marks it applied (ChangeMarketingSuggestionStatus,
 * logged). An admin with Delete:MarketingSuggestion deletes a suggestion for good, one at a time after a
 * confirmation, with its status history (owner, 2026-12-22). Nothing here changes the site.
 */
final class MarketingSuggestionResource extends Resource
{
    protected static ?string $model = MarketingSuggestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_REPORTS;

    protected static ?int $navigationSort = 11;

    protected static ?string $slug = 'marketing/suggestions';

    protected static ?string $modelLabel = 'پیشنهاد';

    protected static ?string $pluralModelLabel = 'پیشنهادها';

    public static function getNavigationBadge(): ?string
    {
        $proposed = MarketingSuggestion::query()->where(MarketingSuggestion::COLUMN_STATUS, MarketingSuggestionStatus::Proposed)->count();

        return $proposed === 0 ? null : PersianDigits::toPersian($proposed);
    }

    public static function table(Table $table): Table
    {
        $levels = ['high' => 'زیاد', 'medium' => 'متوسط', 'low' => 'کم'];

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['analysis', 'assignedAdmin']))
            ->defaultSort(MarketingSuggestion::COLUMN_ID, 'desc')
            ->description('پیشنهادهای مهارت‌های بازاریابی. برای اجرای یک پیشنهاد، شمارهٔ آن (#) را به مهارت ستون «اجرا با» بدهید؛ پیشنهاد «دستی» را مدیر مسئول انجام می‌دهد. تأیید یا «اجراشده» فقط وضعیت را ثبت می‌کند.')
            ->columns([
                IdColumn::make(MarketingSuggestion::COLUMN_ID, searchable: true)
                    ->copyable()->copyableState(fn (MarketingSuggestion $record): string => (string) $record->getId())->copyMessage('شماره کپی شد'),
                TextColumn::make(MarketingSuggestion::COLUMN_PRIORITY)->label('اولویت')->sortable()->badge()
                    ->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state))
                    ->color(fn (int $state): string => match ($state) {
                        1 => 'danger',
                        2 => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make(MarketingSuggestion::COLUMN_TITLE)->label('پیشنهاد')->wrap()->searchable()
                    ->description(fn (MarketingSuggestion $record): string => str($record->getDetail())->limit(180)->toString()),
                TextColumn::make(MarketingSuggestion::COLUMN_AREA)->label('حوزه')->badge()
                    ->formatStateUsing(fn (MarketingArea $state): string => $state->label()),
                TextColumn::make(MarketingSuggestion::COLUMN_TARGET_PATH)->label('صفحه')->placeholder('—')
                    ->description(fn (MarketingSuggestion $record): ?string => $record->getMainKeyword())
                    ->url(fn (MarketingSuggestion $record): ?string => $record->getTargetPath() === null ? null : url($record->getTargetPath()), shouldOpenInNewTab: true),
                TextColumn::make(MarketingSuggestion::COLUMN_FIXER)->label('اجرا با')->badge()->placeholder('تعیین نشده')
                    ->formatStateUsing(fn (MarketingSuggestionFixer $state): string => $state->label())
                    ->color(fn (MarketingSuggestionFixer $state): string => $state === MarketingSuggestionFixer::Manual ? 'gray' : 'primary'),
                TextColumn::make(MarketingSuggestion::COLUMN_ASSIGNED_ADMIN_ID)->label('مسئول')->placeholder('بدون مسئول')
                    ->formatStateUsing(fn (MarketingSuggestion $record): string => (string) $record->getAssignedAdmin()?->getName()),
                TextColumn::make(MarketingSuggestion::COLUMN_IMPACT)->label('اثر / زحمت')
                    ->formatStateUsing(fn (MarketingSuggestion $record): string => ($levels[$record->getImpact()] ?? $record->getImpact()).' / '.($levels[$record->getEffort()] ?? $record->getEffort())),
                TextColumn::make(MarketingSuggestion::COLUMN_STATUS)->label('وضعیت')->badge()
                    ->formatStateUsing(fn (MarketingSuggestionStatus $state): string => $state->label())
                    ->color(fn (MarketingSuggestionStatus $state): string => $state->color())
                    ->description(fn (MarketingSuggestion $record): ?string => $record->getStatusNote()),
                TextColumn::make(MarketingSuggestion::COLUMN_MARKETING_ANALYSIS_ID)->label('مهارت')
                    ->formatStateUsing(fn (MarketingSuggestion $record): string => $record->getAnalysis()->getSkill()->value)
                    ->description(fn (MarketingSuggestion $record): string => $record->getAnalysis()->getSkill()->label().' — '.JalaliDate::display($record->getAnalysis()->getCreatedAt()))
                    ->url(fn (MarketingSuggestion $record): string => url('/admin/'.$record->getAnalysis()->getSkill()->slug()).'?analysis='.$record->getMarketingAnalysisId())
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make(MarketingSuggestion::COLUMN_STATUS)->label('وضعیت')->options(MarketingSuggestionStatus::options()),
                SelectFilter::make(MarketingSuggestion::COLUMN_AREA)->label('حوزه')->options(MarketingArea::options()),
                SelectFilter::make(MarketingSuggestion::COLUMN_FIXER)->label('اجرا با')->options(MarketingSuggestionFixer::options()),
                SelectFilter::make(MarketingSuggestion::COLUMN_ASSIGNED_ADMIN_ID)->label('مسئول')->options(fn (): array => self::adminOptions()),
                SelectFilter::make(MarketingSuggestion::COLUMN_PRIORITY)->label('اولویت')->options([1 => '۱', 2 => '۲', 3 => '۳']),
                SelectFilter::make('skill')->label('مهارت')
                    ->options(array_combine(array_column(MarketingSkill::cases(), 'value'), array_column(MarketingSkill::cases(), 'value')))
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                        : $query->whereHas('analysis', fn (Builder $analysis): Builder => $analysis->where(MarketingAnalysis::COLUMN_SKILL, $data['value']))),
                SelectFilter::make('analysis')->label('اجرا')->attribute(MarketingSuggestion::COLUMN_MARKETING_ANALYSIS_ID)
                    ->options(fn (): array => MarketingAnalysis::query()->latest(MarketingAnalysis::COLUMN_ID)->limit(50)->get()
                        ->mapWithKeys(fn (MarketingAnalysis $analysis): array => [$analysis->getId() => $analysis->getSkill()->value.' — '.JalaliDate::display($analysis->getCreatedAt())])->all()),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('جزئیات')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (MarketingSuggestion $record): string => $record->getTitle())
                    ->modalContent(fn (MarketingSuggestion $record) => view('seo::filament.marketing-suggestion', ['suggestion' => $record->load('events')]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن'),
                Action::make('assign')
                    ->label('تعیین مسئول')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('gray')
                    ->visible(fn (): bool => self::mayReview())
                    ->fillForm(fn (MarketingSuggestion $record): array => ['admin' => $record->getAssignedAdminId(), 'fixer' => $record->getFixer()?->value])
                    ->schema(self::assignSchema())
                    ->action(fn (MarketingSuggestion $record, array $data) => self::assign(collect([$record]), $data)),
                self::statusAction(MarketingSuggestionStatus::Approved, 'تأیید', Heroicon::OutlinedCheck, 'success'),
                self::statusAction(MarketingSuggestionStatus::Applied, 'اجراشده', Heroicon::OutlinedCheckBadge, 'success'),
                self::statusAction(MarketingSuggestionStatus::Dismissed, 'کنار گذاشتن', Heroicon::OutlinedXMark, 'danger'),
                DeleteAction::make()
                    ->label('حذف')
                    ->modalHeading('حذف پیشنهاد')
                    ->modalDescription('این پیشنهاد و تاریخچهٔ وضعیتش برای همیشه حذف شود؟')
                    ->modalSubmitActionLabel('حذف')
                    ->successNotificationTitle('پیشنهاد حذف شد'),
            ])
            ->toolbarActions([
                BulkAction::make('assignSelected')
                    ->label('تعیین مسئول انتخاب‌شده‌ها')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (): bool => self::mayReview())
                    ->schema(self::assignSchema())
                    ->action(fn (Collection $records, array $data) => self::assign($records, $data))
                    ->deselectRecordsAfterCompletion(),
                self::bulkStatusAction(MarketingSuggestionStatus::Approved, 'تأیید انتخاب‌شده‌ها', Heroicon::OutlinedCheck, 'success'),
                self::bulkStatusAction(MarketingSuggestionStatus::Dismissed, 'کنار گذاشتن انتخاب‌شده‌ها', Heroicon::OutlinedXMark, 'danger'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMarketingSuggestions::route('/')];
    }

    private static function statusAction(MarketingSuggestionStatus $status, string $label, Heroicon $icon, string $color): Action
    {
        return Action::make($status->value)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (MarketingSuggestion $record): bool => $record->getStatus()->canBecome($status) && self::mayReview())
            ->schema([Textarea::make('note')->label('یادداشت')->required()->maxLength(1000)->rows(3)])
            ->action(fn (MarketingSuggestion $record, array $data) => self::change(collect([$record]), $status, $data['note']));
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
     * @param  Collection<int, MarketingSuggestion>  $records
     */
    private static function change(Collection $records, MarketingSuggestionStatus $status, string $note): void
    {
        try {
            $changed = app(ChangeMarketingSuggestionStatus::class)(array_values($records->map(fn (MarketingSuggestion $record): int => $record->getId())->all()), $status, trim($note), 'admin', self::admin());
        } catch (MarketingRecordRefused $refused) {
            Notification::make()->title('انجام نشد')->body($refused->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title($status->label().': '.PersianDigits::toPersian(count($changed)))->success()->send();
    }

    /**
     * @return list<Select>
     */
    private static function assignSchema(): array
    {
        return [
            Select::make('admin')->label('مدیر مسئول')->options(fn (): array => self::adminOptions(activeOnly: true))->searchable()->required(),
            Select::make('fixer')->label('اجرا با')->options(MarketingSuggestionFixer::skillOptions())
                ->helperText('خالی بگذارید تا تغییر نکند.'),
        ];
    }

    /**
     * @param  Collection<int, MarketingSuggestion>  $records
     * @param  array<string, mixed>  $data  admin and, optionally, fixer
     */
    private static function assign(Collection $records, array $data): void
    {
        try {
            $assigned = app(AssignMarketingSuggestions::class)(
                array_values($records->map(fn (MarketingSuggestion $record): int => $record->getId())->all()),
                (int) $data['admin'],
                blank($data['fixer'] ?? null) ? null : MarketingSuggestionFixer::from((string) $data['fixer']),
                self::admin(),
            );
        } catch (MarketingRecordRefused $refused) {
            Notification::make()->title('انجام نشد')->body($refused->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title('مسئول تعیین شد: '.PersianDigits::toPersian(count($assigned)))->success()->send();
    }

    /**
     * @return array<int, string>
     */
    private static function adminOptions(bool $activeOnly = false): array
    {
        return AdminUser::query()
            ->when($activeOnly, fn ($query) => $query->where(AdminUser::COLUMN_IS_ACTIVE, true))
            ->orderBy(AdminUser::COLUMN_NAME)
            ->pluck(AdminUser::COLUMN_NAME, 'id')
            ->all();
    }

    private static function mayReview(): bool
    {
        return auth('admin')->user()?->can('Approve:MarketingSuggestion') ?? false;
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }
}
