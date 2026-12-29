<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\SynonymProposals;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplySynonymProposal;
use App\Modules\Seo\Actions\RejectSynonymProposal;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\SynonymProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Resources\SynonymProposals\Pages\ManageSynonymProposals;
use App\Modules\Seo\Models\SynonymProposal;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\AdminNavigation;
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
 * «پیشنهادهای مترادف» (hutana-search-synonyms): search synonym groups to add or extend, or groups to remove, proposed by
 * the SEO MCP agent. Nothing reaches the search until an admin with Approve:SynonymProposal approves a row
 * (ApplySynonymProposal) or the user confirms it in chat. Rows cannot be edited: reject with the reason and the agent
 * proposes again.
 */
final class SynonymProposalResource extends Resource
{
    protected static ?string $model = SynonymProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?string $navigationParentItem = AdminNavigation::SYSTEM_SEO;

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'پیشنهاد مترادف';

    protected static ?string $pluralModelLabel = 'پیشنهادهای مترادف';

    private const int MAX_BULK = 30;

    public static function getNavigationBadge(): ?string
    {
        $pending = SynonymProposal::query()->where(SynonymProposal::COLUMN_STATUS, SeoProposalStatus::Pending)->count();

        return $pending === 0 ? null : PersianDigits::toPersian($pending);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(SynonymProposal::COLUMN_ID, 'desc')
            ->description('مترادف‌های جستجوی پیشنهادی عامل سئو. تا تأیید نشوند جستجو تغییر نمی‌کند. پس از تأیید، همه مترادف‌ها به موتور جستجو فرستاده می‌شوند.')
            ->columns([
                IdColumn::make(),
                TextColumn::make(SynonymProposal::COLUMN_ACTION)->label('نوع')->badge()
                    ->formatStateUsing(fn (SynonymProposalAction $state): string => $state->label())
                    ->color(fn (SynonymProposalAction $state): string => $state === SynonymProposalAction::Remove ? 'danger' : 'info'),
                TextColumn::make(SynonymProposal::COLUMN_TERM)->label('عبارت')->wrap(),
                TextColumn::make(SynonymProposal::COLUMN_SYNONYMS)->label('هم‌معنی‌ها')->badge()->separator(','),
                IconColumn::make(SynonymProposal::COLUMN_IS_ONE_WAY)->label('یک‌طرفه')->boolean(),
                TextColumn::make(SynonymProposal::COLUMN_RATIONALE)->label('دلیل')->wrap()->limit(160)->toggleable(),
                TextColumn::make(SynonymProposal::COLUMN_STATUS)->label('وضعیت')->badge()->formatStateUsing(fn (SeoProposalStatus $state): string => $state->label())
                    ->color(fn (SeoProposalStatus $state): string => match ($state) {
                        SeoProposalStatus::Pending => 'warning',
                        SeoProposalStatus::Applied => 'success',
                        SeoProposalStatus::Rejected => 'danger',
                        SeoProposalStatus::Stale => 'gray',
                    }),
                TextColumn::make(SynonymProposal::COLUMN_REVIEW_NOTE)->label('یادداشت بازبین')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(SynonymProposal::COLUMN_CREATED_AT)->label('زمان')->jalaliDateTime()->toggleable(), // @phpstan-ignore method.notFound (macro)
            ])
            ->filters([
                SelectFilter::make(SynonymProposal::COLUMN_STATUS)->label('وضعیت')->options(SeoProposalStatus::options())->default(SeoProposalStatus::Pending->value),
                SelectFilter::make(SynonymProposal::COLUMN_ACTION)->label('نوع')->options(SynonymProposalAction::options()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('تأیید')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (SynonymProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->requiresConfirmation()
                    ->modalDescription('جستجوی سایت همین حالا تغییر می‌کند.')
                    ->action(fn (SynonymProposal $record) => self::approve(collect([$record]))),
                Action::make('reject')
                    ->label('رد')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (SynonymProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->schema([Textarea::make('note')->label('دلیل رد (به عامل سئو نشان داده می‌شود)')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (SynonymProposal $record, array $data) => self::reject(collect([$record]), $data['note'])),
            ])
            ->toolbarActions([
                BulkAction::make('approveSelected')
                    ->label('تأیید انتخاب‌شده‌ها')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (): bool => self::mayApprove())
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => self::approve($records))
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('rejectSelected')
                    ->label('رد انتخاب‌شده‌ها')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (): bool => self::mayApprove())
                    ->schema([Textarea::make('note')->label('دلیل رد')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (Collection $records, array $data) => self::reject($records, $data['note']))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSynonymProposals::route('/')];
    }

    /**
     * Each row is applied on its own, so one stale or refused row does not block the others.
     *
     * @param  Collection<int, SynonymProposal>  $records
     */
    private static function approve(Collection $records): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $counts = ['applied' => 0, 'stale' => 0, 'refused' => []];

        foreach ($records as $proposal) {
            try {
                $status = app(ApplySynonymProposal::class)($proposal, self::admin());
                $status === SeoProposalStatus::Applied ? $counts['applied']++ : $counts['stale']++;
            } catch (SeoProposalRefused $refused) {
                $counts['refused'][] = '#'.PersianDigits::toPersian($proposal->getId()).': '.$refused->getMessage();
            }
        }

        $notes = [
            ...($counts['stale'] > 0 ? ['پیشنهاد کهنه یعنی گروه مترادف پس از پیشنهاد ساخته، ویرایش یا حذف شده بود؛ چیزی تغییر نکرد.'] : []),
            ...$counts['refused'],
        ];

        Notification::make()
            ->title('انجام شد: '.PersianDigits::toPersian($counts['applied']).' — کهنه: '.PersianDigits::toPersian($counts['stale']).' — نپذیرفته: '.PersianDigits::toPersian(count($counts['refused'])))
            ->body($notes === [] ? null : implode("\n", $notes))
            ->status($counts['refused'] === [] ? 'success' : 'warning')
            ->send();
    }

    /**
     * @param  Collection<int, SynonymProposal>  $records
     */
    private static function reject(Collection $records, string $note): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $rejected = 0;

        foreach ($records as $proposal) {
            try {
                app(RejectSynonymProposal::class)($proposal, self::admin(), $note);
                $rejected++;
            } catch (SeoProposalRefused) {
                // Already reviewed: left as it is.
            }
        }

        Notification::make()->title('رد شد: '.PersianDigits::toPersian($rejected))->success()->send();
    }

    /**
     * @param  Collection<int, SynonymProposal>  $records
     */
    private static function tooMany(Collection $records): bool
    {
        if ($records->count() <= self::MAX_BULK) {
            return false;
        }

        Notification::make()->title('حداکثر '.PersianDigits::toPersian(self::MAX_BULK).' پیشنهاد را با هم انتخاب کنید.')->danger()->send();

        return true;
    }

    private static function mayApprove(): bool
    {
        return auth('admin')->user()?->can('Approve:SynonymProposal') ?? false;
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }
}
