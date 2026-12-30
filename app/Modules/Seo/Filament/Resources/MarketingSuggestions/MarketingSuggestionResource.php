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
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\StagedChangeKind;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages\ManageMarketingSuggestions;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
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
use Illuminate\Support\Str;
use UnitEnum;

/**
 * «پیشنهادها» in the marketing panel: what the marketing skills suggest, highest priority first, each showing the exact
 * name of the skill that suggested it, its #id, the skill that fixes it (fixer) and the admin responsible (owner,
 * 2026-12-12), and linked to the run and findings it comes from. The user gives the #id to the fixing skill. Statuses are bookkeeping: an admin with Approve:MarketingSuggestion approves or
 * dismisses a suggestion, makes the change itself in the panel, then marks it applied (ChangeMarketingSuggestionStatus,
 * logged). An admin with Delete:MarketingSuggestion deletes a suggestion for good, one at a time after a
 * confirmation, with its status history (owner, 2026-12-22); a staged change too, unless the SEO change log points at
 * it (an applied SEO field change keeps its row for the log and seo_revert_change; owner, 2026-12-30). Nothing here changes the site, except staged changes:
 * since the merge (owner, 2026-12-29) the SEO field changes, search synonyms, tags and product category moves the agent
 * staged are rows here too («نوع»), and an admin with that kind's permission applies them («اعمال», the same action
 * as the user's yes in chat, with its stale check and change log) or rejects them («رد»).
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

    /** The «نوع» filter value for marketing ideas, which have no change kind. */
    private const string IDEA = 'idea';

    /** Staged changes applied or rejected at once, as the apply tools allow. */
    private const int MAX_BULK = 20;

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
                    ->description(fn (MarketingSuggestion $record): string => $record->isStagedChange()
                        ? self::plain($record->getAfterText()).' — '.str($record->getDetail())->limit(120)->toString()
                        : str($record->getDetail())->limit(180)->toString()),
                TextColumn::make(MarketingSuggestion::COLUMN_CHANGE_KIND)->label('نوع')->badge()->placeholder('ایده')
                    ->formatStateUsing(fn (StagedChangeKind $state): string => $state->label())
                    ->color('primary'),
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
                TextColumn::make(MarketingSuggestion::COLUMN_MARKETING_ANALYSIS_ID)->label('مهارت')->placeholder('—')
                    ->formatStateUsing(fn (MarketingSuggestion $record): string => (string) $record->getAnalysis()?->getSkill()->value)
                    ->description(fn (MarketingSuggestion $record): ?string => $record->getAnalysis() === null ? null : $record->getAnalysis()->getSkill()->label().' — '.JalaliDate::display($record->getAnalysis()->getCreatedAt()))
                    ->url(fn (MarketingSuggestion $record): ?string => $record->getAnalysis() === null ? null : url('/admin/'.$record->getAnalysis()->getSkill()->slug()).'?analysis='.$record->getMarketingAnalysisId())
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make(MarketingSuggestion::COLUMN_STATUS)->label('وضعیت')->options(MarketingSuggestionStatus::options()),
                SelectFilter::make(MarketingSuggestion::COLUMN_CHANGE_KIND)->label('نوع')
                    ->options([self::IDEA => 'ایده', ...StagedChangeKind::options()])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        self::IDEA => $query->whereNull(MarketingSuggestion::COLUMN_CHANGE_KIND),
                        default => $query->where(MarketingSuggestion::COLUMN_CHANGE_KIND, $data['value']),
                    }),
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
                Action::make('apply')
                    ->label('اعمال')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (MarketingSuggestion $record): bool => self::isPendingChange($record) && self::mayApply($record))
                    ->modalDescription(fn (MarketingSuggestion $record): string => 'این تغییر همین حالا روی سایت می‌نشیند: «'.self::plain($record->getAfterText()).'»')
                    ->schema(fn (MarketingSuggestion $record): array => [
                        Textarea::make('note')
                            ->label(self::needsReviewNote($record) ? 'یادداشت بازبینی (لازم)' : 'یادداشت (اختیاری)')
                            ->required(self::needsReviewNote($record))
                            ->maxLength(1000)
                            ->rows(3),
                    ])
                    ->action(fn (MarketingSuggestion $record, array $data) => self::applyChanges(collect([$record]), $data['note'] ?? null)),
                Action::make('reject')
                    ->label('رد')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (MarketingSuggestion $record): bool => self::isPendingChange($record) && self::mayApply($record))
                    ->schema([Textarea::make('note')->label('دلیل رد (به عامل نشان داده می‌شود)')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (MarketingSuggestion $record, array $data) => self::rejectChanges(collect([$record]), $data['note'])),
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
                    ->visible(fn (MarketingSuggestion $record): bool => ! self::isLogged($record))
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
                BulkAction::make('applySelected')
                    ->label('اعمال تغییرهای انتخاب‌شده')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->schema([Textarea::make('note')->label('یادداشت (برای تغییرهای سلامت لازم است)')->maxLength(1000)->rows(3)])
                    ->action(fn (Collection $records, array $data) => self::applyChanges($records, $data['note'] ?? null))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('rejectSelected')
                    ->label('رد تغییرهای انتخاب‌شده')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->schema([Textarea::make('note')->label('دلیل رد')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (Collection $records, array $data) => self::rejectChanges($records, $data['note']))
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
            ->visible(fn (MarketingSuggestion $record): bool => ! $record->isStagedChange() && $record->getStatus()->canBecome($status) && self::mayReview())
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
     * Applies each pending staged change on its own (the action of its kind, as the user's yes in chat does), so one
     * stale or refused row does not block the others. Ideas and rows already reviewed are skipped.
     *
     * @param  Collection<int, MarketingSuggestion>  $records
     */
    private static function applyChanges(Collection $records, ?string $note): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $counts = ['applied' => 0, 'stale' => 0, 'refused' => []];

        foreach ($records->filter(fn (MarketingSuggestion $record): bool => self::isPendingChange($record)) as $record) {
            $kind = $record->getChangeKind();
            $change = $record->getStagedChange();

            if ($kind === null || $change === null || ! self::mayApply($record)) {
                $counts['refused'][] = '#'.PersianDigits::toPersian($record->getId()).': اجازهٔ اعمال این نوع تغییر را ندارید.';

                continue;
            }

            try {
                $status = app($kind->applyAction())($change, self::admin(), $note);
                $status === SeoProposalStatus::Applied ? $counts['applied']++ : $counts['stale']++;
            } catch (SeoProposalRefused $refused) {
                $counts['refused'][] = '#'.PersianDigits::toPersian($record->getId()).': '.$refused->getMessage();
            }
        }

        $notes = [
            ...($counts['stale'] > 0 ? ['تغییر کهنه یعنی مقدار فعلی پس از پیشنهاد عوض شده بود؛ چیزی تغییر نکرد.'] : []),
            ...$counts['refused'],
        ];

        Notification::make()
            ->title('اعمال شد: '.PersianDigits::toPersian($counts['applied']).' — کهنه: '.PersianDigits::toPersian($counts['stale']).' — نپذیرفته: '.PersianDigits::toPersian(count($counts['refused'])))
            ->body($notes === [] ? null : implode("\n", $notes))
            ->status($counts['refused'] === [] ? 'success' : 'warning')
            ->send();
    }

    /**
     * @param  Collection<int, MarketingSuggestion>  $records
     */
    private static function rejectChanges(Collection $records, string $note): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $rejected = 0;

        foreach ($records->filter(fn (MarketingSuggestion $record): bool => self::isPendingChange($record) && self::mayApply($record)) as $record) {
            $kind = $record->getChangeKind();
            $change = $record->getStagedChange();

            if ($kind === null || $change === null) {
                continue;
            }

            try {
                app($kind->rejectAction())($change, self::admin(), $note);
                $rejected++;
            } catch (SeoProposalRefused) {
                // Already reviewed: left as it is.
            }
        }

        Notification::make()->title('رد شد: '.PersianDigits::toPersian($rejected))->success()->send();
    }

    /**
     * @param  Collection<int, MarketingSuggestion>  $records
     */
    private static function tooMany(Collection $records): bool
    {
        if ($records->count() <= self::MAX_BULK) {
            return false;
        }

        Notification::make()->title('حداکثر '.PersianDigits::toPersian(self::MAX_BULK).' تغییر را با هم انتخاب کنید.')->danger()->send();

        return true;
    }

    private static function isPendingChange(MarketingSuggestion $record): bool
    {
        return $record->isStagedChange() && $record->getStatus() === MarketingSuggestionStatus::Proposed;
    }

    /**
     * Whether an applied SEO field change in seo_change_log points at this row, which then cannot be deleted.
     */
    private static function isLogged(MarketingSuggestion $record): bool
    {
        return $record->getChangeKind() === StagedChangeKind::SeoField
            && SeoChange::query()->where(SeoChange::COLUMN_SEO_PROPOSAL_ID, $record->getId())->exists();
    }

    private static function needsReviewNote(MarketingSuggestion $record): bool
    {
        $change = $record->getStagedChange();

        return $change instanceof SeoProposal && $change->needsYmylReview();
    }

    private static function mayApply(MarketingSuggestion $record): bool
    {
        $kind = $record->getChangeKind();

        return $kind !== null && (auth('admin')->user()?->can($kind->permission()) ?? false);
    }

    /**
     * Rich text (descriptions, page bodies) as plain text, shortened, for the list; links show their target.
     */
    private static function plain(?string $value): string
    {
        $value = (string) preg_replace('#<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', '$2 [$1]', (string) $value);

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 600);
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
