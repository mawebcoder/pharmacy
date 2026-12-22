<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Resources\Products\RelationManagers;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Queries\AdminNames;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Pricing\Models\VariantPrice;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\PersianDigits;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The price history of every SKU of the product, deleted SKUs included: the prices table (roadmap D3.2, owner
 * 2026-12-17) read only, newest first. Each SKU's own history is also on its edit form (PriceHistoryTable).
 */
final class PriceHistoryRelationManager extends RelationManager
{
    use AuthorizesThroughProduct;

    protected static string $relationship = 'priceRecords';

    protected static ?string $title = 'تاریخچه قیمت';

    protected static ?string $modelLabel = 'رکورد قیمت';

    protected static ?string $pluralModelLabel = 'رکوردهای قیمت';

    /** @var array<int, ProductVariant>|null */
    private ?array $variants = null;

    /** @var array<int, string>|null */
    private ?array $adminNames = null;

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->description('هر تغییر قیمت روی جعبه، قیمت فروش یا حراج یک SKU یک رکورد تازه می‌سازد. تازه‌ترین رکورد هر SKU قیمت فعلی سایت است.')
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc($query->qualifyColumn(VariantPrice::COLUMN_ID)))
            ->paginated([10, 25, 50])
            ->columns([
                IdColumn::make(),
                TextColumn::make(VariantPrice::COLUMN_CREATED_AT)->label('زمان')->jalaliDateTime(), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                TextColumn::make(VariantPrice::COLUMN_VARIANT_ID)
                    ->label('SKU')
                    ->state(fn (VariantPrice $record): string => $this->variant($record)?->getSku() ?? '—')
                    ->description(fn (VariantPrice $record): ?string => $this->variantNote($record)),
                TextColumn::make(VariantPrice::COLUMN_REASON)
                    ->label('دلیل')
                    ->formatStateUsing(fn (PriceChangeReason $state): string => $state->label()),
                TextColumn::make(VariantPrice::COLUMN_COMPARE_AT_PRICE)->label('روی جعبه')->toman()->placeholder('—'), // @phpstan-ignore method.notFound (macro)
                TextColumn::make(VariantPrice::COLUMN_PRICE)->label('قیمت فروش')->toman()->weight('bold'), // @phpstan-ignore method.notFound (macro)
                TextColumn::make(VariantPrice::COLUMN_DISCOUNT)
                    ->label('تخفیف')
                    ->toman() // @phpstan-ignore method.notFound (macro)
                    ->description(fn (VariantPrice $record): ?string => ($percent = $record->discountPercent()) === null || $percent <= 0 ? null : PersianDigits::toPersian(rtrim(rtrim(number_format($percent, 2), '0'), '.')).'٪')
                    ->placeholder('—'),
                TextColumn::make(VariantPrice::COLUMN_SALE_PRICE)->label('حراج')->toman()->placeholder('—'), // @phpstan-ignore method.notFound (macro)
                TextColumn::make(VariantPrice::COLUMN_FLAGS)
                    ->label('نکته')
                    ->badge()
                    ->color('warning')
                    ->state(fn (VariantPrice $record): array => array_map(VariantPrice::flagLabel(...), $record->getFlags()))
                    ->placeholder('—'),
                TextColumn::make(VariantPrice::COLUMN_CHANGED_BY)
                    ->label('توسط')
                    ->state(fn (VariantPrice $record): string => $record->getChangedBy() === null ? 'سیستم' : ($this->adminName($record->getChangedBy()) ?? 'مدیر حذف‌شده')),
            ])
            ->filters([
                SelectFilter::make(VariantPrice::COLUMN_VARIANT_ID)
                    ->label('SKU')
                    ->options(fn (): array => array_map(fn (ProductVariant $variant): string => $variant->getSku(), $this->variants())),
                SelectFilter::make(VariantPrice::COLUMN_REASON)->label('دلیل')->options(PriceChangeReason::options()),
            ])
            ->emptyStateHeading('رکورد قیمتی ثبت نشده است.');
    }

    private function variant(VariantPrice $record): ?ProductVariant
    {
        return $this->variants()[$record->getVariantId()] ?? null;
    }

    private function variantNote(VariantPrice $record): ?string
    {
        $variant = $this->variant($record);

        if ($variant === null) {
            return null;
        }

        return $variant->trashed() ? $variant->getTitleFa().' (حذف‌شده)' : $variant->getTitleFa();
    }

    /**
     * @return array<int, ProductVariant> variant id => variant
     */
    private function variants(): array
    {
        return $this->variants ??= ProductVariant::withTrashed()
            ->where(ProductVariant::COLUMN_PRODUCT_ID, $this->product()->getId())
            ->orderBy(ProductVariant::COLUMN_SORT)
            ->get()
            ->keyBy(fn (ProductVariant $variant): int => $variant->getId())
            ->all();
    }

    private function adminName(int $adminId): ?string
    {
        $this->adminNames ??= app(AdminNames::class)->for(array_values(array_filter(array_map(
            intval(...),
            $this->product()->priceRecords()->whereNotNull(VariantPrice::COLUMN_CHANGED_BY)->distinct()->pluck(VariantPrice::COLUMN_CHANGED_BY)->all(),
        ))));

        return $this->adminNames[$adminId] ?? null;
    }

    private function product(): Product
    {
        /** @var Product */
        return $this->getOwnerRecord();
    }
}
