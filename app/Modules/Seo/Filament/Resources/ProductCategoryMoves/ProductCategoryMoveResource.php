<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Resources\ProductCategoryMoves;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplyProductCategoryMove;
use App\Modules\Seo\Actions\RejectProductCategoryMove;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Resources\ProductCategoryMoves\Pages\ManageProductCategoryMoves;
use App\Modules\Seo\Models\ProductCategoryMove;
use App\Modules\Shared\Support\AdminNavigation;
use App\Modules\Shared\Support\PersianDigits;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * «جابه‌جایی محصول‌ها» (owner, 2026-12-12): products the SEO MCP agent proposes to move to another main subcategory,
 * often for a marketing suggestion. Nothing reaches the site until an admin with Approve:ProductCategoryMove approves a
 * row (ApplyProductCategoryMove) or the user confirms it in chat. Rows cannot be edited: reject with the reason and the
 * agent stages again.
 */
final class ProductCategoryMoveResource extends Resource
{
    protected static ?string $model = ProductCategoryMove::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'سیستم';

    protected static ?string $navigationParentItem = AdminNavigation::SYSTEM_SEO;

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'seo/category-moves';

    protected static ?string $modelLabel = 'جابه‌جایی محصول';

    protected static ?string $pluralModelLabel = 'جابه‌جایی محصول‌ها';

    public static function getNavigationBadge(): ?string
    {
        $pending = ProductCategoryMove::query()->where(ProductCategoryMove::COLUMN_STATUS, SeoProposalStatus::Pending)->count();

        return $pending === 0 ? null : PersianDigits::toPersian($pending);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('toSubcategory.category'))
            ->defaultSort(ProductCategoryMove::COLUMN_ID, 'desc')
            ->description('محصول‌هایی که عامل سئو پیشنهاد داده به زیردستهٔ اصلی دیگری بروند تا یک صفحه صاحب یک جستجو باشد. تا تأیید نشوند چیزی در سایت تغییر نمی‌کند.')
            ->columns([
                TextColumn::make(ProductCategoryMove::COLUMN_ID)->label('#')->formatStateUsing(fn (int $state): string => '#'.$state),
                TextColumn::make(ProductCategoryMove::COLUMN_PRODUCT_IDS)->label('محصولات')
                    ->getStateUsing(fn (ProductCategoryMove $record): string => self::productNames($record))
                    ->description(fn (ProductCategoryMove $record): string => 'از: '.self::fromNames($record))
                    ->wrap()
                    ->limit(400),
                TextColumn::make(ProductCategoryMove::COLUMN_TO_SUBCATEGORY_ID)->label('به')
                    ->formatStateUsing(fn (ProductCategoryMove $record): string => trim($record->getToSubcategory()?->getCategory()?->getNameFa().' ← '.$record->getToSubcategory()?->getNameFa(), ' ←'))
                    ->url(fn (ProductCategoryMove $record): ?string => $record->getToSubcategory()?->url(), shouldOpenInNewTab: true),
                TextColumn::make(ProductCategoryMove::COLUMN_MARKETING_SUGGESTION_ID)->label('پیشنهاد')->placeholder('—')
                    ->formatStateUsing(fn (int $state): string => '#'.$state),
                TextColumn::make(ProductCategoryMove::COLUMN_RATIONALE)->label('دلیل')->wrap()->limit(160)->toggleable(),
                TextColumn::make(ProductCategoryMove::COLUMN_STATUS)->label('وضعیت')->badge()->formatStateUsing(fn (SeoProposalStatus $state): string => $state->label())
                    ->color(fn (SeoProposalStatus $state): string => match ($state) {
                        SeoProposalStatus::Pending => 'warning',
                        SeoProposalStatus::Applied => 'success',
                        SeoProposalStatus::Rejected => 'danger',
                        SeoProposalStatus::Stale => 'gray',
                    }),
                TextColumn::make(ProductCategoryMove::COLUMN_REVIEW_NOTE)->label('یادداشت بازبین')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make(ProductCategoryMove::COLUMN_CREATED_AT)->label('زمان')->jalaliDateTime()->toggleable(), // @phpstan-ignore method.notFound (macro)
            ])
            ->filters([
                SelectFilter::make(ProductCategoryMove::COLUMN_STATUS)->label('وضعیت')->options(SeoProposalStatus::options())->default(SeoProposalStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('تأیید و اعمال')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (ProductCategoryMove $record): bool => $record->isPending() && self::mayApprove())
                    ->requiresConfirmation()
                    ->modalDescription('این محصول‌ها همین حالا به زیردستهٔ تازه می‌روند.')
                    ->action(fn (ProductCategoryMove $record) => self::approve($record)),
                Action::make('reject')
                    ->label('رد')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (ProductCategoryMove $record): bool => $record->isPending() && self::mayApprove())
                    ->schema([Textarea::make('note')->label('دلیل رد (به عامل سئو نشان داده می‌شود)')->required()->maxLength(1000)->rows(3)])
                    ->action(fn (ProductCategoryMove $record, array $data) => self::reject($record, $data['note'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProductCategoryMoves::route('/')];
    }

    private static function approve(ProductCategoryMove $move): void
    {
        try {
            $status = app(ApplyProductCategoryMove::class)($move, self::admin());
        } catch (SeoProposalRefused $refused) {
            Notification::make()->title('انجام نشد')->body($refused->getMessage())->danger()->send();

            return;
        }

        $status === SeoProposalStatus::Applied
            ? Notification::make()->title('محصول‌ها جابه‌جا شدند')->success()->send()
            : Notification::make()->title('کهنه')->body('زیردستهٔ اصلی محصولی پس از پیشنهاد تغییر کرده یا محصول یا زیردسته حذف شده بود؛ چیزی تغییر نکرد.')->warning()->send();
    }

    private static function reject(ProductCategoryMove $move, string $note): void
    {
        try {
            app(RejectProductCategoryMove::class)($move, self::admin(), $note);
        } catch (SeoProposalRefused $refused) {
            Notification::make()->title('انجام نشد')->body($refused->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title('رد شد')->success()->send();
    }

    private static function productNames(ProductCategoryMove $record): string
    {
        $names = Product::query()->withTrashed()->whereKey($record->getProductIds())->pluck(Product::COLUMN_NAME_FA, Product::COLUMN_ID);

        return collect($record->getProductIds())->map(fn (int $id): string => (string) ($names[$id] ?? '#'.$id))->implode('، ');
    }

    private static function fromNames(ProductCategoryMove $record): string
    {
        $names = Subcategory::query()->withTrashed()->whereKey(array_filter($record->getBeforeSubcategoryIds()))->pluck(Subcategory::COLUMN_NAME_FA, Subcategory::COLUMN_ID);

        return collect($record->getBeforeSubcategoryIds())->unique()->map(fn (?int $id): string => $id === null ? 'بدون زیردسته' : (string) ($names[$id] ?? '#'.$id))->implode('، ');
    }

    private static function mayApprove(): bool
    {
        return auth('admin')->user()?->can('Approve:ProductCategoryMove') ?? false;
    }

    private static function admin(): AdminUser
    {
        /** @var AdminUser */
        return auth('admin')->user();
    }
}
