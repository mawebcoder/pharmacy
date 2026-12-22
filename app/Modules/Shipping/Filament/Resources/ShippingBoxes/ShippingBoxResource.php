<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Resources\ShippingBoxes;

use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Filament\Clusters\Packing;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages\CreateShippingBox;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages\EditShippingBox;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages\ListShippingBoxes;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\RelationManagers\MovementsRelationManager;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\RelationManagers\PurchasesRelationManager;
use App\Modules\Shipping\Http\Requests\SaveShippingBoxRequest;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use App\Modules\Shipping\Models\ShippingBoxPurchase;
use App\Modules\Shipping\Packing\BoxPacker;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * «کارتن‌ها» (roadmap S31, owner 2026-11-17): the boxes we pack in, smallest first, with inner sizes, their own
 * weight and the most a parcel in each may weigh. Seeded with Tipax's standard cartons 1–11; boxes we do not stock are switched off, never deleted.
 * Each box has its own page with its purchases and stock log; the list shows the stock, red below «هشدار کمبود
 * کارتن», and the latest purchase price (owner, 2026-12-22).
 */
final class ShippingBoxResource extends Resource
{
    protected static ?string $model = ShippingBox::class;

    protected static ?string $cluster = Packing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'کارتن';

    protected static ?string $pluralModelLabel = 'کارتن‌ها';

    public static function form(Schema $schema): Schema
    {
        $rules = SaveShippingBoxRequest::baseRules();
        $side = fn (string $column, string $label, string $hint): TextInput => TextInput::make($column)->label($label)->helperText($hint)->numeric()->integer()->suffix('سانتی‌متر')->required()->rules($rules[$column]);

        return $schema
            ->columns(3)
            ->components([
                TextInput::make(ShippingBox::COLUMN_NAME)->label('نام')->required()->maxLength(60)->rules($rules[ShippingBox::COLUMN_NAME]),
                TextInput::make(ShippingBox::COLUMN_TIPAX_SIZE)
                    ->label('شماره کارتن تیپاکس')
                    ->numeric()
                    ->integer()
                    ->helperText('اگر یکی از کارتن‌های استاندارد تیپاکس است (۱ تا ۱۱).')
                    ->rules($rules[ShippingBox::COLUMN_TIPAX_SIZE]),
                Toggle::make(ShippingBox::COLUMN_IS_ACTIVE)->label('در دسترس')->helperText('کارتنی که نداریم را خاموش کنید.')->default(true)->inline(false),
                $side(ShippingBox::COLUMN_LENGTH_CM, 'طول داخلی', 'ضلع بلندتر کف کارتن، از داخل.'),
                $side(ShippingBox::COLUMN_WIDTH_CM, 'عرض داخلی', 'ضلع کوتاه‌تر کف کارتن، از داخل.'),
                $side(ShippingBox::COLUMN_HEIGHT_CM, 'ارتفاع داخلی', 'از کف تا در کارتن، از داخل.'),
                TextInput::make(ShippingBox::COLUMN_EMPTY_WEIGHT_G)
                    ->label('وزن خود کارتن')
                    ->numeric()
                    ->integer()
                    ->suffix('گرم')
                    ->required()
                    ->helperText('با پرکننده (نایلون حباب‌دار، چسب). در وزن بسته حساب می‌شود.')
                    ->rules($rules[ShippingBox::COLUMN_EMPTY_WEIGHT_G]),
                TextInput::make(ShippingBox::COLUMN_MAX_WEIGHT_G)
                    ->label('حداکثر وزن بسته')
                    ->numeric()
                    ->integer()
                    ->suffix('گرم')
                    ->required()
                    ->default(BoxPacker::MAX_PARCEL_WEIGHT_G)
                    ->helperText('بیشترین وزنی که این کارتن تحمل می‌کند، با وزن خود کارتن؛ حداکثر '.PersianDigits::toPersian(BoxPacker::MAX_PARCEL_WEIGHT_G / 1000).' کیلوگرم (سقف تاپین). کارتن با رسیدن به این وزن یا پر شدن فضایش، هر کدام زودتر، بسته می‌شود.')
                    // Filament resolves the other field's path for «more than the box's own weight».
                    ->gt(ShippingBox::COLUMN_EMPTY_WEIGHT_G)
                    ->rules(array_values(array_filter($rules[ShippingBox::COLUMN_MAX_WEIGHT_G], fn (string $rule): bool => ! str_starts_with($rule, 'gt:')))),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => self::withStock($query))
            ->defaultSort(ShippingBox::COLUMN_SORT)
            ->paginated(false)
            ->description('از کوچک به بزرگ. بسته‌بندی کوچک‌ترین کارتنی را برمی‌دارد که همه کالاها در آن جا شوند و وزنش از حداکثر همان کارتن بیشتر نشود. کارتن شمارش‌شده‌ای که موجودی ندارد کنار گذاشته می‌شود. برای ثبت خرید یا اصلاح موجودی، روی کارتن بزنید.')
            ->columns([
                IdColumn::make(),
                TextColumn::make(ShippingBox::COLUMN_NAME)->label('نام'),
                TextColumn::make('sizes')
                    ->label('ابعاد داخلی')
                    ->state(fn (ShippingBox $record): string => $record->sizesLabel()),
                TextColumn::make('stock')
                    ->label('موجودی')
                    ->state(fn (ShippingBox $record): string => self::isCounted($record) ? PersianDigits::toPersian((string) self::stockOf($record)).' عدد' : 'شمارش نشده')
                    ->color(fn (ShippingBox $record): string => ! self::isCounted($record) ? 'gray' : (self::isLow($record) ? 'danger' : 'success'))
                    ->icon(fn (ShippingBox $record): ?Heroicon => self::isCounted($record) && self::isLow($record) ? Heroicon::ExclamationTriangle : null)
                    ->description(fn (ShippingBox $record): ?string => self::isCounted($record) && self::isLow($record)
                        ? 'کمتر از '.PersianDigits::toPersian((string) app(StoreSettings::class)->lowBoxStockBelow()).'، کارتن بخرید'
                        : null),
                TextColumn::make('latest_price')
                    ->label('آخرین قیمت خرید')
                    ->state(fn (ShippingBox $record): string => $record->getAttribute('latest_price') === null ? '—' : Toman::format((int) $record->getAttribute('latest_price'))),
                TextColumn::make(ShippingBox::COLUMN_EMPTY_WEIGHT_G)
                    ->label('وزن کارتن')
                    ->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state).' گرم'),
                TextColumn::make(ShippingBox::COLUMN_MAX_WEIGHT_G)
                    ->label('حداکثر وزن بسته')
                    ->formatStateUsing(fn (int $state): string => PersianDigits::toPersian(rtrim(rtrim(number_format($state / 1000, 1), '0'), '.')).' کیلوگرم'),
                IconColumn::make(ShippingBox::COLUMN_IS_ACTIVE)->label('در دسترس')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label('صفحه کارتن'),
            ]);
    }

    public static function getRelations(): array
    {
        return [PurchasesRelationManager::class, MovementsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShippingBoxes::route('/'),
            'create' => CreateShippingBox::route('/create'),
            'edit' => EditShippingBox::route('/{record}/edit'),
        ];
    }

    /**
     * Adds each box's stock, whether it is counted, and its latest purchase price to the list query.
     *
     * @param  Builder<ShippingBox>  $query
     * @return Builder<ShippingBox>
     */
    private static function withStock(Builder $query): Builder
    {
        $boxKey = (new ShippingBox)->getTable().'.'.ShippingBox::COLUMN_ID;

        return $query
            ->select((new ShippingBox)->getTable().'.*')
            ->selectSub(ShippingBoxMovement::query()->whereColumn(ShippingBoxMovement::COLUMN_BOX_ID, $boxKey)->selectRaw('COALESCE(SUM('.ShippingBoxMovement::COLUMN_QUANTITY.'), 0)'), 'stock_level')
            ->selectSub(ShippingBoxMovement::query()->whereColumn(ShippingBoxMovement::COLUMN_BOX_ID, $boxKey)->whereIn(ShippingBoxMovement::COLUMN_REASON, [BoxMovementReason::Purchase->value, BoxMovementReason::Count->value])->selectRaw('COUNT(*)'), 'stock_counts')
            ->selectSub(ShippingBoxPurchase::query()->whereColumn(ShippingBoxPurchase::COLUMN_BOX_ID, $boxKey)->orderByDesc(ShippingBoxPurchase::COLUMN_PURCHASED_ON)->orderByDesc(ShippingBoxPurchase::COLUMN_ID)->limit(1)->select(ShippingBoxPurchase::COLUMN_UNIT_PRICE), 'latest_price');
    }

    private static function isCounted(ShippingBox $box): bool
    {
        return (int) $box->getAttribute('stock_counts') > 0;
    }

    private static function stockOf(ShippingBox $box): int
    {
        return (int) $box->getAttribute('stock_level');
    }

    private static function isLow(ShippingBox $box): bool
    {
        return self::stockOf($box) < app(StoreSettings::class)->lowBoxStockBelow();
    }
}
