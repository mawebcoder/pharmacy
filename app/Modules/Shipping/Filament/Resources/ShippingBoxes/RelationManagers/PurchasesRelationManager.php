<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Resources\ShippingBoxes\RelationManagers;

use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Actions\RecordShippingBoxPurchase;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Models\ShippingBoxPurchase;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A box's purchases («خریدهای کارتن», owner 2026-12-22), latest first: «ثبت خرید» adds one and its boxes to stock; the
 * latest one's unit price is the box's price at checkout. Purchases are never edited or deleted.
 */
final class PurchasesRelationManager extends RelationManager
{
    protected static string $relationship = 'purchases';

    protected static ?string $title = 'خریدهای کارتن';

    protected static ?string $modelLabel = 'خرید کارتن';

    protected static ?string $pluralModelLabel = 'خریدهای کارتن';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth('admin')->user()?->can('view', $ownerRecord) ?? false;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('creator')->reorder()->orderByDesc(ShippingBoxPurchase::COLUMN_PURCHASED_ON)->orderByDesc(ShippingBoxPurchase::COLUMN_ID))
            ->description('آخرین خرید، قیمت کارتن در هزینه ارسال را تعیین می‌کند. خریدها ویرایش یا حذف نمی‌شوند؛ اشتباه را با «اصلاح موجودی» درست کنید.')
            ->emptyStateHeading('هنوز خریدی ثبت نشده')
            ->columns([
                IdColumn::make(),
                TextColumn::make(ShippingBoxPurchase::COLUMN_PURCHASED_ON)->label('تاریخ خرید')->jalaliDate(), // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                TextColumn::make(ShippingBoxPurchase::COLUMN_QUANTITY)->label('تعداد')->formatStateUsing(fn (int $state): string => PersianDigits::toPersian((string) $state)),
                TextColumn::make(ShippingBoxPurchase::COLUMN_UNIT_PRICE)->label('قیمت هر کارتن')->toman(), // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                TextColumn::make('total')
                    ->label('جمع')
                    ->state(fn (ShippingBoxPurchase $record): string => Toman::format($record->getQuantity() * $record->getUnitPrice())),
                TextColumn::make(ShippingBoxPurchase::COLUMN_SUPPLIER)->label('فروشنده')->placeholder('—'),
                TextColumn::make(ShippingBoxPurchase::COLUMN_NOTE)->label('توضیح')->placeholder('—')->wrap(),
                TextColumn::make('creator.name')->label('ثبت‌کننده')->placeholder('—'),
            ])
            ->headerActions([
                Action::make('recordPurchase')
                    ->label('ثبت خرید')
                    ->icon(Heroicon::OutlinedPlus)
                    ->visible(fn (): bool => auth('admin')->user()?->can('update', $this->getOwnerRecord()) ?? false)
                    ->modalHeading(fn (): string => 'ثبت خرید '.$this->box()->getName())
                    ->schema([
                        TextInput::make('quantity')->label('تعداد')->numeric()->integer()->minValue(1)->maxValue(100_000)->required(),
                        TextInput::make('unit_price')
                            ->label('قیمت هر کارتن')
                            ->toman() // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                            ->required()
                            ->helperText('قیمت خرید یک کارتن. اگر آخرین خرید باشد، درصدی از آن (در تنظیمات فروشگاه) به هزینه ارسال سفارش‌هایی که در این کارتن بسته می‌شوند اضافه می‌شود.'),
                        DatePicker::make('purchased_on')->label('تاریخ خرید')->jalali()->default(now())->maxDate(now())->required(), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                        TextInput::make('supplier')->label('فروشنده')->maxLength(120),
                        TextInput::make('note')->label('توضیح')->maxLength(500),
                    ])
                    ->action(function (array $data, RecordShippingBoxPurchase $recordPurchase): void {
                        $_ = $recordPurchase(
                            boxId: $this->box()->getId(),
                            quantity: (int) $data['quantity'],
                            unitPrice: (int) $data['unit_price'],
                            purchasedOn: Carbon::parse((string) $data['purchased_on']),
                            supplier: $data['supplier'] ?? null,
                            note: $data['note'] ?? null,
                            adminId: (int) auth('admin')->id(),
                        );
                        $this->dispatch('box-stock-changed');
                        Notification::make()->title('خرید ثبت شد و به موجودی اضافه شد.')->success()->send();
                    }),
            ]);
    }

    private function box(): ShippingBox
    {
        /** @var ShippingBox */
        return $this->getOwnerRecord();
    }
}
