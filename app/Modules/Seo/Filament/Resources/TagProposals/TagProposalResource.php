<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\TagProposals;

use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplyTagProposal;
use App\Modules\Seo\Actions\RejectTagProposal;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\TagProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Resources\TagProposals\Pages\ManageTagProposals;
use App\Modules\Seo\Models\TagProposal;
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
 * «پیشنهادهای برچسب» (hutana-seo-mcp): new tags, or products to tag with existing ones, proposed by the SEO MCP agent.
 * Nothing reaches the site until an admin with Approve:TagProposal approves a row (ApplyTagProposal) or the user
 * confirms it in chat. Rows cannot be edited: reject with the reason and the agent proposes again.
 */
final class TagProposalResource extends Resource
{
    protected static ?string $model = TagProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?string $navigationParentItem = AdminNavigation::SYSTEM_SEO;

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'پیشنهاد برچسب';

    protected static ?string $pluralModelLabel = 'پیشنهادهای برچسب';

    private const int MAX_BULK = 20;

    public static function getNavigationBadge(): ?string
    {
        $pending = TagProposal::query()->where(TagProposal::COLUMN_STATUS, SeoProposalStatus::Pending)->count();

        return $pending === 0 ? null : PersianDigits::toPersian($pending);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(TagProposal::COLUMN_ID, 'desc')
            ->description('برچسب‌های پیشنهادی عامل سئو. تا تأیید نشوند چیزی در سایت تغییر نمی‌کند. چیزی حذف یا از محصولی برداشته نمی‌شود؛ فقط برچسب تازه ساخته یا به محصول افزوده می‌شود.')
            ->columns([
                IdColumn::make(),
                TextColumn::make(TagProposal::COLUMN_ACTION)->label('نوع')->badge()->formatStateUsing(fn (TagProposalAction $state): string => $state->label()),
                TextColumn::make(TagProposal::COLUMN_NAME_FA)->label('برچسب')
                    ->getStateUsing(fn (TagProposal $record): string => $record->getNameFa() ?? (string) $record->getTag()?->getNameFa())
                    ->description(fn (TagProposal $record): ?string => $record->getSlug() ?? $record->getTag()?->getSlug())
                    ->wrap(),
                TextColumn::make(TagProposal::COLUMN_PRODUCT_IDS)->label('محصولات')
                    ->getStateUsing(fn (TagProposal $record): string => self::productNames($record))
                    ->description(fn (TagProposal $record): string => PersianDigits::toPersian(count($record->getProductIds())).' محصول')
                    ->placeholder('—')
                    ->wrap()
                    ->limit(400),
                TextColumn::make(TagProposal::COLUMN_TYPE)->label('گونه')->badge()->placeholder('—')
                    ->formatStateUsing(fn (TagType $state): string => $state->label())
                    ->color(fn (TagType $state): string => $state->color()),
                IconColumn::make(TagProposal::COLUMN_IS_FEATURED)->label('ویژه در صفحه اصلی')->boolean()->placeholder('—'),
                TextColumn::make(TagProposal::COLUMN_RATIONALE)->label('دلیل')->wrap()->limit(160)->toggleable(),
                TextColumn::make(TagProposal::COLUMN_STATUS)->label('وضعیت')->badge()->formatStateUsing(fn (SeoProposalStatus $state): string => $state->label())
                    ->color(fn (SeoProposalStatus $state): string => match ($state) {
                        SeoProposalStatus::Pending => 'warning',
                        SeoProposalStatus::Applied => 'success',
                        SeoProposalStatus::Rejected => 'danger',
                        SeoProposalStatus::Stale => 'gray',
                    }),
                TextColumn::make(TagProposal::COLUMN_REVIEW_NOTE)->label('یادداشت بازبین')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(TagProposal::COLUMN_CREATED_AT)->label('زمان')->jalaliDateTime()->toggleable(), // @phpstan-ignore method.notFound (macro)
            ])
            ->filters([
                SelectFilter::make(TagProposal::COLUMN_STATUS)->label('وضعیت')->options(SeoProposalStatus::options())->default(SeoProposalStatus::Pending->value),
                SelectFilter::make(TagProposal::COLUMN_ACTION)->label('نوع')->options(TagProposalAction::options()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('تأیید و اعمال')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (TagProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->requiresConfirmation()
                    ->modalDescription('این برچسب همین حالا در سایت ساخته یا به محصولات افزوده می‌شود.')
                    ->action(fn (TagProposal $record) => self::approve(collect([$record]))),
                Action::make('reject')
                    ->label('رد')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (TagProposal $record): bool => $record->isPending() && self::mayApprove())
                    ->schema([Textarea::make('note')->label('دلیل رد (به عامل سئو نشان داده می‌شود)')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (TagProposal $record, array $data) => self::reject(collect([$record]), $data['note'])),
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
        return ['index' => ManageTagProposals::route('/')];
    }

    /**
     * Each row is applied on its own, so one stale or refused row does not block the others.
     *
     * @param  Collection<int, TagProposal>  $records
     */
    private static function approve(Collection $records): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $counts = ['applied' => 0, 'stale' => 0, 'refused' => []];

        foreach ($records as $proposal) {
            try {
                $status = app(ApplyTagProposal::class)($proposal, self::admin());
                $status === SeoProposalStatus::Applied ? $counts['applied']++ : $counts['stale']++;
            } catch (SeoProposalRefused $refused) {
                $counts['refused'][] = '#'.PersianDigits::toPersian($proposal->getId()).': '.$refused->getMessage();
            }
        }

        $notes = [
            ...($counts['stale'] > 0 ? ['پیشنهاد کهنه یعنی نام یا نامک پس از پیشنهاد گرفته شده یا برچسب حذف شده بود؛ چیزی تغییر نکرد.'] : []),
            ...$counts['refused'],
        ];

        Notification::make()
            ->title('انجام شد: '.PersianDigits::toPersian($counts['applied']).' — کهنه: '.PersianDigits::toPersian($counts['stale']).' — نپذیرفته: '.PersianDigits::toPersian(count($counts['refused'])))
            ->body($notes === [] ? null : implode("\n", $notes))
            ->status($counts['refused'] === [] ? 'success' : 'warning')
            ->send();
    }

    /**
     * @param  Collection<int, TagProposal>  $records
     */
    private static function reject(Collection $records, string $note): void
    {
        if (self::tooMany($records)) {
            return;
        }

        $rejected = 0;

        foreach ($records as $proposal) {
            try {
                app(RejectTagProposal::class)($proposal, self::admin(), $note);
                $rejected++;
            } catch (SeoProposalRefused) {
                // Already reviewed: left as it is.
            }
        }

        Notification::make()->title('رد شد: '.PersianDigits::toPersian($rejected))->success()->send();
    }

    /**
     * @param  Collection<int, TagProposal>  $records
     */
    private static function tooMany(Collection $records): bool
    {
        if ($records->count() <= self::MAX_BULK) {
            return false;
        }

        Notification::make()->title('حداکثر '.PersianDigits::toPersian(self::MAX_BULK).' پیشنهاد را با هم انتخاب کنید.')->danger()->send();

        return true;
    }

    private static function productNames(TagProposal $record): string
    {
        $names = Product::query()->whereKey($record->getProductIds())->pluck(Product::COLUMN_NAME_FA, Product::COLUMN_ID);

        return collect($record->getProductIds())->map(fn (int $id): string => (string) ($names[$id] ?? '#'.$id))->implode('، ');
    }

    private static function mayApprove(): bool
    {
        return auth('admin')->user()?->can('Approve:TagProposal') ?? false;
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }
}
