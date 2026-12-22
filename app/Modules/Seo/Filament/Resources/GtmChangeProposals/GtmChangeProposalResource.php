<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\GtmChangeProposals;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplyGtmChanges;
use App\Modules\Seo\Actions\ChangeGtmChangeStatus;
use App\Modules\Seo\Enums\GtmChangeKind;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Filament\Resources\GtmChangeProposals\Pages\ManageGtmChangeProposals;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Models\GtmChangeProposal;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * «تغییرات تگ منیجر» in the marketing panel (owner, 2026-12-11): the Google Tag Manager changes hutana-tag-manager
 * staged, in the order they are applied, each with its Tag Manager API body, triggers, reason, Preview check and status
 * history. An admin with Approve:GtmChangeProposal approves or dismisses them, creates approved ones in the GTM
 * workspace («اعمال در GTM», ApplyGtmChanges) and publishes the workspace from the page header (PublishGtmWorkspace).
 */
final class GtmChangeProposalResource extends Resource
{
    protected static ?string $model = GtmChangeProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = SearchConsolePage::NAVIGATION_GROUP;

    protected static ?string $navigationParentItem = AdminNavigation::MARKETING_TAG_MANAGER;

    protected static ?int $navigationSort = 41;

    protected static ?string $slug = 'marketing/gtm-changes';

    protected static ?string $modelLabel = 'تغییر تگ منیجر';

    protected static ?string $pluralModelLabel = 'تغییرات تگ منیجر';

    public static function getNavigationBadge(): ?string
    {
        $proposed = GtmChangeProposal::query()->where(GtmChangeProposal::COLUMN_STATUS, MarketingSuggestionStatus::Proposed)->count();

        return $proposed === 0 ? null : PersianDigits::toPersian($proposed);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(GtmChangeProposal::COLUMN_ID)
            ->description('تغییرهایی که مهارت hutana-tag-manager برای کانتینر GTM-MSTTDHZP پیشنهاد داده است. «اعمال در GTM» آن‌ها را در فضای کاری می‌سازد؛ بازدیدکننده‌ها تا «انتشار در GTM» چیزی نمی‌بینند.')
            ->columns([
                IdColumn::make(searchable: true),
                TextColumn::make(GtmChangeProposal::COLUMN_KIND)->label('نوع')->badge()
                    ->formatStateUsing(fn (GtmChangeKind $state): string => $state->label()),
                TextColumn::make(GtmChangeProposal::COLUMN_NAME)->label('نام')->searchable()->fontFamily('mono')
                    ->description(fn (GtmChangeProposal $record): string => str($record->getReason())->limit(120)->toString()),
                TextColumn::make(GtmChangeProposal::COLUMN_FIRING_TRIGGERS)->label('تریگر')
                    ->state(fn (GtmChangeProposal $record): string => implode('، ', $record->getFiringTriggers()))->placeholder('—'),
                TextColumn::make(GtmChangeProposal::COLUMN_STATUS)->label('وضعیت')->badge()
                    ->formatStateUsing(fn (MarketingSuggestionStatus $state): string => $state->label())
                    ->color(fn (MarketingSuggestionStatus $state): string => $state->color())
                    ->description(fn (GtmChangeProposal $record): ?string => $record->getStatusNote()),
                TextColumn::make(GtmChangeProposal::COLUMN_GTM_ID)->label('شناسه در GTM')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make(GtmChangeProposal::COLUMN_STATUS)->label('وضعیت')->options(MarketingSuggestionStatus::options()),
                SelectFilter::make(GtmChangeProposal::COLUMN_KIND)->label('نوع')->options(GtmChangeKind::options()),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('جزئیات')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (GtmChangeProposal $record): string => $record->getName())
                    ->modalContent(fn (GtmChangeProposal $record) => view('seo::filament.gtm-change-proposal', ['proposal' => $record->load('history')]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن'),
                self::statusAction(MarketingSuggestionStatus::Approved, 'تأیید', Heroicon::OutlinedCheck, 'success'),
                Action::make('apply')
                    ->label('اعمال در GTM')
                    ->icon(Heroicon::OutlinedCloudArrowUp)
                    ->color('primary')
                    ->visible(fn (GtmChangeProposal $record): bool => $record->getStatus() === MarketingSuggestionStatus::Approved && self::mayReview())
                    ->requiresConfirmation()
                    ->modalDescription('در فضای کاری GTM ساخته می‌شود؛ تا انتشار، بازدیدکننده‌ها چیزی نمی‌بینند.')
                    ->action(fn (GtmChangeProposal $record) => self::apply(collect([$record]))),
                self::statusAction(MarketingSuggestionStatus::Dismissed, 'کنار گذاشتن', Heroicon::OutlinedXMark, 'danger'),
            ])
            ->toolbarActions([
                BulkAction::make('applySelected')
                    ->label('اعمال انتخاب‌شده‌ها در GTM')
                    ->icon(Heroicon::OutlinedCloudArrowUp)
                    ->visible(fn (): bool => self::mayReview())
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => self::apply($records))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageGtmChangeProposals::route('/')];
    }

    public static function mayReview(): bool
    {
        return auth('admin')->user()?->can(ChangeGtmChangeStatus::PERMISSION) ?? false;
    }

    private static function statusAction(MarketingSuggestionStatus $status, string $label, Heroicon $icon, string $color): Action
    {
        return Action::make($status->value)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->visible(fn (GtmChangeProposal $record): bool => $record->getStatus()->canBecome($status) && self::mayReview())
            ->schema([Textarea::make('note')->label('یادداشت')->required()->maxLength(1000)->rows(3)])
            ->action(function (GtmChangeProposal $record, array $data) use ($status): void {
                try {
                    app(ChangeGtmChangeStatus::class)([$record->getId()], $status, trim($data['note']), 'admin', self::admin());
                } catch (MarketingRecordRefused $refused) {
                    Notification::make()->title('انجام نشد')->body($refused->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title($status->label())->success()->send();
            });
    }

    /**
     * @param  Collection<int, GtmChangeProposal>  $records
     */
    private static function apply(Collection $records): void
    {
        try {
            $result = app(ApplyGtmChanges::class)(array_values($records->map(fn (GtmChangeProposal $record): int => $record->getId())->all()), 'از پنل اعمال شد', 'admin', self::admin());
        } catch (MarketingRecordRefused $refused) {
            Notification::make()->title('انجام نشد')->body($refused->getMessage())->danger()->send();

            return;
        }

        $applied = PersianDigits::toPersian(count($result['applied']));

        $result['failed'] === null
            ? Notification::make()->title('در GTM ساخته شد: '.$applied)->success()->send()
            : Notification::make()->title('ساخته شد: '.$applied.'؛ بقیه انجام نشد')->body($result['failed']['message'])->warning()->send();
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }
}
