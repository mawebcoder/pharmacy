<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Filament\Resources\Products\RelationManagers;

use App\Modules\Catalog\Actions\DeleteProductVariant;
use App\Modules\Catalog\Actions\ReorderProductVariants;
use App\Modules\Catalog\Actions\SaveProductVariant;
use App\Modules\Catalog\Actions\SetDefaultVariant;
use App\Modules\Catalog\Actions\SetStockHold;
use App\Modules\Catalog\Data\ProductVariantData;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Exceptions\ProductChangeRefused;
use App\Modules\Catalog\Filament\Forms\BoxCapacityFields;
use App\Modules\Catalog\Filament\Forms\BoxPriceCalculatorFields;
use App\Modules\Catalog\Http\Requests\StoreProductVariantRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Media\Filament\Forms\ImageUpload;
use App\Modules\Media\Filament\Tables\ImageThumbnail;
use App\Modules\Pricing\Actions\CalculateVariantPrice;
use App\Modules\Pricing\Filament\Support\PricingGuide;
use App\Modules\Pricing\Livewire\PriceHistoryTable;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Variants of a product (roadmap D3.1): sizes in mm, weight in grams. The price (D3.2, owner 2026-12-17) is typed in
 * toman and saved as a new price record: the box price and the selling price, or a discount % that fills the selling
 * price in (and the other way round); the edit form lists the SKU's price records. Saving goes through
 * SaveProductVariant; refusals are shown as notifications. A SKU may have its own photo (S13), shown first on the
 * product page while that SKU is picked.
 */
final class VariantsRelationManager extends RelationManager
{
    use AuthorizesThroughProduct;

    protected static string $relationship = 'variants';

    protected static ?string $title = 'تنوع‌ها';

    protected static ?string $modelLabel = 'تنوع';

    protected static ?string $pluralModelLabel = 'تنوع‌ها';

    public function form(Schema $schema): Schema
    {
        $rules = fn (?ProductVariant $record, string $field): array => StoreProductVariantRequest::baseRules($record?->getId())[$field];
        $millimetres = fn (string $field, string $label): TextInput => TextInput::make($field)
            ->label($label)
            ->numeric()
            ->suffix('میلی‌متر')
            ->rules(fn (?ProductVariant $record): array => $rules($record, $field));

        return $schema
            ->columns(1)
            ->components([
                Section::make('مشخصات')
                    ->columns(3)
                    ->schema([
                        TextInput::make(ProductVariant::COLUMN_TITLE_FA)
                            ->label('عنوان تنوع')
                            ->placeholder('مثلاً ۳۰ عددی یا ۵۰ میلی‌لیتر')
                            ->required()
                            ->rules(fn (?ProductVariant $record): array => $rules($record, ProductVariant::COLUMN_TITLE_FA)),
                        TextInput::make(ProductVariant::COLUMN_SKU)
                            ->label('SKU')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->helperText('خالی بگذارید تا خودکار ساخته شود.')
                            ->rules(fn (?ProductVariant $record): array => $rules($record, ProductVariant::COLUMN_SKU)),
                        TextInput::make(ProductVariant::COLUMN_BARCODE)
                            ->label('بارکد')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->rules(fn (?ProductVariant $record): array => $rules($record, ProductVariant::COLUMN_BARCODE)),
                    ]),
                Section::make('تصویر')
                    ->description('اختیاری. وقتی مشتری این تنوع را انتخاب کند، این تصویر اول گالری محصول نشان داده می‌شود.')
                    ->collapsible()
                    ->schema([
                        ImageUpload::make(ProductVariant::IMAGE_PHOTO, 'product')->label('تصویر این تنوع'),
                    ]),
                Section::make('قیمت')
                    ->columns(3)
                    ->collapsible()
                    ->schema([
                        PricingGuide::skuForm()->columnSpanFull(),
                        ...BoxPriceCalculatorFields::fields(fn (Get $get, Set $set): mixed => self::fillSellingPrice($get, $set)),
                        BoxPriceCalculatorFields::lockUntilCalculated(TextInput::make(ProductVariant::COLUMN_OFFICIAL_PRICE))
                            ->label('قیمت روی جعبه')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set): mixed => self::fillSellingPrice($get, $set))
                            ->helperText('قیمت خط‌خورده در سایت. برای دارو الزامی است. اول از خالص و سود حساب می‌شود، بعد قابل تغییر است.'),
                        TextInput::make(ProductVariantData::FIELD_DISCOUNT_PERCENT)
                            ->label('تخفیف روی جعبه')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(99)
                            ->suffix('٪')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set): mixed => self::fillSellingPrice($get, $set))
                            ->dehydrateStateUsing(fn (mixed $state): float => blank($state) ? 0.0 : (float) $state)
                            ->helperText('اختیاری؛ قیمت فروش را از روی آن پر می‌کند (گرد به پایین تا ۱٬۰۰۰ تومان).'),
                        TextInput::make(ProductVariantData::FIELD_SELLING_PRICE)
                            ->label('قیمت فروش')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set): mixed => self::fillDiscount($get, $set))
                            ->helperText('خالی: همان قیمت روی جعبه. تخفیف = روی جعبه منهای قیمت فروش.'),
                        TextInput::make(ProductVariant::COLUMN_HARAJ_PERCENT)
                            ->label('تخفیف حراج')
                            ->numeric()
                            ->suffix('٪')
                            ->live(onBlur: true)
                            ->placeholder(fn (): string => $this->product()->getHarajPercent() === null ? 'بدون حراج' : 'از محصول: '.PersianDigits::toPersian(self::percentText($this->product()->getHarajPercent())).'٪')
                            ->helperText(fn (Get $get): string => $this->harajPreview($get)),
                        Livewire::make(PriceHistoryTable::class, fn (ProductVariant $record): array => ['variant' => $record->getId()])
                            ->key('price-history')
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                    ]),
                Section::make('موجودی و تاریخ انقضا')
                    ->columns(3)
                    ->schema([
                        Select::make(ProductVariant::COLUMN_STOCK_STATUS)
                            ->label('وضعیت موجودی')
                            ->options(StockStatus::options())
                            ->default(StockStatus::OutOfStock->value)
                            ->disabled()
                            ->dehydrated()
                            ->helperText('خودکار: با قیمت روی جعبه «موجود»، بدون آن «ناموجود». «ناموجود (دستی)» از جدول تنوع‌ها.')
                            ->required(),
                        Toggle::make(ProductVariant::COLUMN_IS_NEAR_EXPIRY)
                            ->label('زودمصرف')
                            ->live()
                            ->inline(false)
                            ->helperText('نشان «زودمصرف» و تاریخ انقضا روی سایت.'),
                        DatePicker::make(ProductVariant::COLUMN_EXPIRY_DATE)
                            ->label('تاریخ انقضا')
                            ->jalali() // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                            ->visible(fn (Get $get): bool => (bool) $get(ProductVariant::COLUMN_IS_NEAR_EXPIRY))
                            ->required(fn (Get $get): bool => (bool) $get(ProductVariant::COLUMN_IS_NEAR_EXPIRY)),
                    ]),
                Section::make('ارسال')
                    ->description('وزن الزامی است و همراه «جا در کارتن‌ها» کارتن و هزینه ارسال را تعیین می‌کند؛ ابعاد اختیاری است.')
                    ->columns(4)
                    ->schema([
                        TextInput::make(ProductVariant::COLUMN_WEIGHT_G)
                            ->label('وزن')
                            ->numeric()
                            ->suffix('گرم')
                            ->required()
                            ->helperText('وزن کالا با بسته‌بندی خودش؛ هزینه ارسال از آن حساب می‌شود.')
                            ->rules(fn (?ProductVariant $record): array => $rules($record, ProductVariant::COLUMN_WEIGHT_G)),
                        $millimetres(ProductVariant::COLUMN_LENGTH_MM, 'طول'),
                        $millimetres(ProductVariant::COLUMN_WIDTH_MM, 'عرض'),
                        $millimetres(ProductVariant::COLUMN_HEIGHT_MM, 'ارتفاع'),
                        Toggle::make(ProductVariant::COLUMN_DIMENSIONS_VERIFIED)->label('ابعاد اندازه‌گیری شده'),
                        Toggle::make(ProductVariant::COLUMN_SHIP_SEPARATELY)->label('ارسال جداگانه'),
                        Toggle::make(ProductVariant::COLUMN_REQUIRES_COLD_CHAIN)
                            ->label('نیاز به زنجیره سرد')
                            ->helperText('ارسال آن در فاز اول ممکن نیست.'),
                    ]),
                BoxCapacityFields::section(),
                Section::make('محدودیت‌ها')
                    ->columns(2)
                    ->schema([
                        TextInput::make(ProductVariant::COLUMN_MAX_PER_ORDER)
                            ->label('حداکثر تعداد در هر سفارش')
                            ->numeric()
                            ->helperText('خالی یعنی عدد محصول، و اگر آن هم خالی باشد تنظیم کلی فروشگاه.')
                            ->rules(fn (?ProductVariant $record): array => $rules($record, ProductVariant::COLUMN_MAX_PER_ORDER)),
                        Toggle::make(ProductVariant::COLUMN_IS_ACTIVE)
                            ->label('فعال')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute(ProductVariant::COLUMN_TITLE_FA)
            ->defaultSort(ProductVariant::COLUMN_SORT)
            ->reorderable(ProductVariant::COLUMN_SORT, fn (): bool => $this->canChange())
            ->description('ترتیب ردیف‌ها را با کشیدن تغییر دهید: اگر SKU پیش‌فرض ناموجود شود، اولین تنوع موجود به همین ترتیب جای آن را می‌گیرد.')
            ->columns([
                IdColumn::make(searchable: true),
                ImageThumbnail::make(ProductVariant::IMAGE_PHOTO, 'product'),
                TextColumn::make(ProductVariant::COLUMN_TITLE_FA)
                    ->label('عنوان')
                    ->badge(fn (ProductVariant $record): bool => $this->isChosenDefault($record))
                    ->color(fn (ProductVariant $record): ?string => $this->isChosenDefault($record) ? 'primary' : null)
                    ->description(fn (ProductVariant $record): ?string => $this->defaultNote($record)),
                TextColumn::make(ProductVariant::COLUMN_SKU)->label('SKU')->searchable()->copyable(),
                TextColumn::make(ProductVariant::COLUMN_OFFICIAL_PRICE)->label('روی جعبه')->toman()->placeholder('—'), // @phpstan-ignore method.notFound (macro)
                TextColumn::make(ProductVariant::COLUMN_PRICE)->label('قیمت فروش')->toman(), // @phpstan-ignore method.notFound (macro)
                TextColumn::make(ProductVariant::COLUMN_SALE_PRICE)
                    ->label('قیمت حراج')
                    ->toman() // @phpstan-ignore method.notFound (macro)
                    ->description(fn (ProductVariant $record): ?string => $this->harajLabel($record))
                    ->placeholder('—'),
                TextColumn::make(ProductVariant::COLUMN_STOCK_STATUS)
                    ->label('موجودی')
                    ->badge()
                    ->formatStateUsing(fn (StockStatus $state, ProductVariant $record): string => $record->isHeldOutOfStock() ? 'ناموجود (دستی)' : $state->label())
                    ->color(fn (StockStatus $state): string => $state->color()),
                IconColumn::make(ProductVariant::COLUMN_IS_ACTIVE)->label('فعال')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn (): bool => $this->canChange())
                    ->using(fn (array $data): ProductVariant => $this->save($data)),
            ])
            ->recordActions([
                // «ناموجود (دستی)» (owner, 2026-12-02): out of stock whatever its price, until released.
                Action::make('holdOutOfStock')
                    ->label('ناموجود کن')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('warning')
                    ->visible(fn (ProductVariant $record): bool => $this->canChange() && ! $record->isHeldOutOfStock())
                    ->requiresConfirmation()
                    ->modalDescription('این تنوع تا وقتی «بازگرداندن موجودی» را بزنید ناموجود می‌ماند، حتی با قیمت روی جعبه.')
                    ->action(function (ProductVariant $record, SetStockHold $hold): void {
                        $hold([$record->getId()], true, (int) auth('admin')->id());
                        Notification::make()->success()->title('تنوع ناموجود شد.')->send();
                    }),
                Action::make('releaseStock')
                    ->label('بازگرداندن موجودی')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('success')
                    ->visible(fn (ProductVariant $record): bool => $this->canChange() && $record->isHeldOutOfStock())
                    ->action(function (ProductVariant $record, SetStockHold $hold): void {
                        $hold([$record->getId()], false, (int) auth('admin')->id());
                        Notification::make()->success()->title('موجودی دوباره از قیمت تنوع تعیین می‌شود.')->send();
                    }),
                Action::make('makeDefault')
                    ->label('پیش‌فرض کن')
                    ->icon('heroicon-o-star')
                    ->visible(fn (ProductVariant $record): bool => $this->canChange() && $record->isActive() && ! $this->isChosenDefault($record))
                    ->action(function (ProductVariant $record, SetDefaultVariant $setDefault): void {
                        try {
                            $setDefault($this->product(), $record);
                        } catch (ProductChangeRefused $refused) {
                            Notification::make()->danger()->title($refused->getMessage())->send();

                            return;
                        }

                        Notification::make()->success()->title('SKU پیش‌فرض تغییر کرد.')->send();
                    }),
                EditAction::make()
                    ->visible(fn (): bool => $this->canChange())
                    ->mutateRecordDataUsing(fn (ProductVariant $record, array $data): array => [
                        ...$data,
                        BoxCapacityFields::STATE => BoxCapacityFields::state($record->getId()),
                        ProductVariantData::FIELD_SELLING_PRICE => $record->getPrice() > 0 ? $record->getPrice() : null,
                        ProductVariantData::FIELD_DISCOUNT_PERCENT => self::discountOf($record->getOfficialPrice(), $record->getPrice()),
                    ])
                    ->using(fn (ProductVariant $record, array $data): ProductVariant => $this->save($data, $record)),
                DeleteAction::make()
                    ->visible(fn (): bool => $this->canChange())
                    ->using(function (ProductVariant $record, Action $action, DeleteProductVariant $deleteVariant): bool {
                        try {
                            $deleteVariant($record);
                        } catch (ProductChangeRefused $refused) {
                            $action->failureNotificationTitle($refused->getMessage());

                            return false;
                        }

                        return true;
                    }),
            ]);
    }

    /**
     * Drag and drop goes through ReorderProductVariants (not Filament's direct update), so the search document
     * follows the new order.
     *
     * @param  array<int|string>  $order
     */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        abort_unless($this->canChange(), 403);

        app(ReorderProductVariants::class)($this->product(), array_values(array_map(intval(...), $order)));
    }

    /**
     * «۱۵٪ (از محصول)» / «۱۰٪ (اختصاصی)» under the haraj price; null without a haraj.
     */
    private function harajLabel(ProductVariant $variant): ?string
    {
        $own = $variant->getHarajPercent();
        $percent = $own ?? $this->product()->getHarajPercent();

        if ($percent === null || $percent <= 0) {
            return null;
        }

        return PersianDigits::toPersian(self::percentText($percent)).'٪ ('.($own === null ? 'از محصول' : 'اختصاصی').')';
    }

    /**
     * What the haraj price will be with the typed (or inherited) percentage, at the typed selling price.
     */
    private function harajPreview(Get $get): string
    {
        $price = Toman::rialFromInput($get(ProductVariantData::FIELD_SELLING_PRICE)) ?? Toman::rialFromInput($get(ProductVariant::COLUMN_OFFICIAL_PRICE)) ?? 0;

        if ($price === 0) {
            return 'بعد از وارد کردن قیمت روی جعبه.';
        }

        $percent = $this->typedOrInheritedHaraj($get(ProductVariant::COLUMN_HARAJ_PERCENT));

        $preview = $percent === null
            ? 'بدون حراج.'
            : 'قیمت حراج: '.Toman::format(CalculateVariantPrice::harajPrice($price, $percent)).' (از قیمت فروش '.Toman::format($price).').';

        return $preview.' خالی: درصد محصول؛ ۰: بدون حراج برای همین تنوع.';
    }

    /**
     * The typed discount % fills the selling price in: the box price less it, rounded down to 1,000 toman.
     */
    private static function fillSellingPrice(Get $get, Set $set): null
    {
        $box = Toman::rialFromInput($get(ProductVariant::COLUMN_OFFICIAL_PRICE));
        $discount = $get(ProductVariantData::FIELD_DISCOUNT_PERCENT);

        if ($box !== null && $box > 0 && ! blank($discount)) {
            $set(ProductVariantData::FIELD_SELLING_PRICE, Toman::fromRial(CalculateVariantPrice::sellingPrice($box, (float) $discount)));
        }

        return null;
    }

    /**
     * The typed selling price fills the discount % in.
     */
    private static function fillDiscount(Get $get, Set $set): null
    {
        $set(ProductVariantData::FIELD_DISCOUNT_PERCENT, self::discountOf(Toman::rialFromInput($get(ProductVariant::COLUMN_OFFICIAL_PRICE)), Toman::rialFromInput($get(ProductVariantData::FIELD_SELLING_PRICE)) ?? 0));

        return null;
    }

    /**
     * The discount % of a selling price off a box price, to two decimals; null without a box price, or when the
     * selling price is above it (saving then says so).
     */
    private static function discountOf(?int $boxPrice, int $price): ?float
    {
        return $boxPrice === null || $boxPrice <= 0 || $price <= 0 || $price > $boxPrice ? null : round(($boxPrice - $price) / $boxPrice * 100, 2);
    }

    private function typedOrInheritedHaraj(mixed $typed): ?float
    {
        $percent = blank($typed) ? $this->product()->getHarajPercent() : (float) $typed;

        return $percent !== null && $percent > 0 ? $percent : null;
    }

    private static function percentText(float $percent): string
    {
        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.');
    }

    /**
     * Which row is the default, and which one the site shows while the chosen default is out of stock.
     */
    private function defaultNote(ProductVariant $variant): ?string
    {
        $shown = $this->product()->getDefaultVariant()?->getId() === $variant->getId();

        return match (true) {
            $this->isChosenDefault($variant) && $shown => 'SKU پیش‌فرض',
            $this->isChosenDefault($variant) => 'SKU پیش‌فرض (ناموجود؛ فعلاً نمایش داده نمی‌شود)',
            $shown && $this->product()->getDefaultVariantId() !== null => 'در سایت به‌جای پیش‌فرض ناموجود',
            $shown => 'در سایت نمایش داده می‌شود',
            default => null,
        };
    }

    private function isChosenDefault(ProductVariant $variant): bool
    {
        return $this->product()->getDefaultVariantId() === $variant->getId();
    }

    private function product(): Product
    {
        /** @var Product $product */
        $product = $this->getOwnerRecord();

        return $product;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(array $data, ?ProductVariant $variant = null): ProductVariant
    {
        $product = $this->product();

        try {
            $saved = app(SaveProductVariant::class)($product, ProductVariantData::fromArray($data), $variant);
            BoxCapacityFields::save($saved->getId(), $data);

            return $saved;
        } catch (ProductChangeRefused $refused) {
            Notification::make()->danger()->title($refused->getMessage())->persistent()->send();
            throw new Halt($refused->getMessage(), $refused->getCode(), $refused);
        }
    }
}
