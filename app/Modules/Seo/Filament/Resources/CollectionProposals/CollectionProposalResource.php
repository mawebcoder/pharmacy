<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\CollectionProposals;

use App\Modules\Catalog\Models\Product;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplyCollectionProposal;
use App\Modules\Seo\Actions\RejectCollectionProposal;
use App\Modules\Seo\Enums\CollectionProposalAction;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Resources\CollectionProposals\Pages\ManageCollectionProposals;
use App\Modules\Seo\Models\CollectionProposal;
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
 * «پیشنهادهای کالکشن» (hutana-seo-mcp): new collections, or products to add to existing ones, proposed by the SEO MCP
 * agent. Nothing reaches the site until an admin with Approve:CollectionProposal approves a row
 * (ApplyCollectionProposal) or the user confirms it in chat. Rows cannot be edited: reject with the reason and the
 * agent proposes again.
 */
final class CollectionProposalResource extends Resource
{
    protected static ?string $model = CollectionProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'پیشنهاد کالکشن';

    protected static ?string $pluralModelLabel = 'پیشنهادهای کالکشن';

    private const int MAX_BULK = 20;

    public static function getNavigationBadge(): ?string
    {
        $pending = CollectionProposal::query()->where(CollectionProposal::COLUMN_STATUS, SeoProposalStatus::Pending)->count();

        return $pending === 0 ? null : PersianDigits::toPersian($pending);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(CollectionProposal::COLUMN_ID, 'desc')
            ->description('کالکشن‌های پیشنهادی عامل سئو. تا تأیید نشوند چیزی در سایت تغییر نمی‌کند. چیزی حذف یا جابه‌جا نمی‌شود؛ فقط کالکشن تازه ساخته یا محصول به انتهای کالکشن افزوده می‌شود.')
            ->columns([
                TextColumn::make(CollectionProposal::COLUMN_ACTION)->label('نوع')->badge()->formatStateUsing(fn (CollectionProposalAction $state): string => $state->label()),
                TextColumn::make(CollectionProposal::COLUMN_NAME_FA)->label('کالکشن')
                    ->getStateUsing(fn (CollectionProposal $record): string => $record->getNameFa() ?? (string) $record->getCollection()?->getNameFa())
                    ->description(fn (CollectionProposal $record): ?string => $record->getSlug() ?? $record->getCollection()?->getSlug())
                    ->wrap(),
                TextColumn::make(CollectionProposal::COLUMN_PRODUCT_IDS)->label('محصولات')
                    ->getStateUsing(fn (CollectionProposal $record): string => self::productNames($record))
                    ->description(fn (CollectionProposal $record): string => PersianDigits::toPersian(count($record->getProductIds())).' محصول')
                    ->wrap()
                    ->limit(400),
                IconColumn::make(CollectionProposal::COLUMN_IS_ACTIVE)->label('فعال پس از ساخت')->boolean()->placeholder('—'),
                TextColumn::make(CollectionProposal::COLUMN_DESCRIPTION)->label('توضیحات')->wrap()->limit(200)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(CollectionProposal::COLUMN_RATIONALE)->label('دلیل')->wrap()->limit(160)->toggleable(),
                TextColumn::make(CollectionProposal::COLUMN_STATUS)->label('وضعیت')->badge()->formatStateUsing(fn (SeoProposalStatus $state): string => $state->label())
                    ->color(fn (SeoProposalStatus $state): string => match ($state) {
                        SeoProposalStatus::Pending => 'warning',
                        SeoProposalStatus::Applied => 'success',
                        SeoProposalStatus::Rejected => 'danger',
                        SeoProposalStatus::Stale => 'gray',
                    }),
                TextColumn::make(CollectionProposal::COLUMN_REVIEW_NOTE)->label('یادداشت بازبین')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(CollectionProposal::COLUMN_CREATED_AT)->label('زمان')->jalaliDateTime()->toggleable(), // @phpstan-ignore method.notFound (macro)
            ])
            ->filters([
                SelectFilter::make(CollectionProposal::COLUMN_STATUS)->label('وضعیت')->options(SeoProposalStatus::options())->default(SeoProposalStatus::Pending->value),
                SelectFilter::make(CollectionProposal::COLUMN_ACTION)->label('نوع')->options(CollectionProposalAction::options()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('تأیید و ساخت')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (CollectionProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->requiresConfirmation()
                    ->modalDescription('این کالکشن همین حالا در سایت ساخته یا پر می‌شود.')
                    ->action(fn (CollectionProposal $record) => self::approve(collect([$record]))),
                Action::make('reject')
                    ->label('رد')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (CollectionProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->schema([Textarea::make('note')->label('دلیل رد (به عامل سئو نشان داده می‌شود)')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (CollectionProposal $record, array $data) => self::reject(collect([$record]), $data['note'])),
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
        return ['index' => ManageCollectionProposals::route('/')];
    }

    /**
     * Each row is applied on its own, so one stale or refused row does not block the others.
     *
     * @param  Collection<int, CollectionProposal>  $records
     */
    private static function approve(Collection $records): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $counts = ['applied' => 0, 'stale' => 0, 'refused' => []];

        foreach ($records as $proposal) {
            try {
                $status = app(ApplyCollectionProposal::class)($proposal, self::admin());
                $status === SeoProposalStatus::Applied ? $counts['applied']++ : $counts['stale']++;
            } catch (SeoProposalRefused $refused) {
                $counts['refused'][] = '#'.PersianDigits::toPersian($proposal->getId()).': '.$refused->getMessage();
            }
        }

        $notes = [
            ...($counts['stale'] > 0 ? ['پیشنهاد کهنه یعنی نام یا نامک پس از پیشنهاد گرفته شده یا کالکشن حذف شده بود؛ چیزی تغییر نکرد.'] : []),
            ...$counts['refused'],
        ];

        Notification::make()
            ->title('انجام شد: '.PersianDigits::toPersian($counts['applied']).' — کهنه: '.PersianDigits::toPersian($counts['stale']).' — نپذیرفته: '.PersianDigits::toPersian(count($counts['refused'])))
            ->body($notes === [] ? null : implode("\n", $notes))
            ->status($counts['refused'] === [] ? 'success' : 'warning')
            ->send();
    }

    /**
     * @param  Collection<int, CollectionProposal>  $records
     */
    private static function reject(Collection $records, string $note): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $rejected = 0;

        foreach ($records as $proposal) {
            try {
                app(RejectCollectionProposal::class)($proposal, self::admin(), $note);
                $rejected++;
            } catch (SeoProposalRefused) {
                // Already reviewed: left as it is.
            }
        }

        Notification::make()->title('رد شد: '.PersianDigits::toPersian($rejected))->success()->send();
    }

    /**
     * @param  Collection<int, CollectionProposal>  $records
     */
    private static function tooMany(Collection $records): bool
    {
        if ($records->count() <= self::MAX_BULK) {
            return false;
        }

        Notification::make()->title('حداکثر '.PersianDigits::toPersian(self::MAX_BULK).' پیشنهاد را با هم انتخاب کنید.')->danger()->send();

        return true;
    }

    private static function productNames(CollectionProposal $record): string
    {
        $names = Product::query()->whereKey($record->getProductIds())->pluck(Product::COLUMN_NAME_FA, Product::COLUMN_ID);

        return collect($record->getProductIds())->map(fn (int $id): string => (string) ($names[$id] ?? '#'.$id))->implode('، ');
    }

    private static function mayApprove(): bool
    {
        return auth('admin')->user()?->can('Approve:CollectionProposal') ?? false;
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }
}
