<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Resources\ShippingBoxes\RelationManagers;

use App\Modules\Orders\Filament\Resources\Orders\OrderResource;
use App\Modules\Shared\Filament\Tables\IdColumn;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shipping\Actions\CountShippingBoxStock;
use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A box's stock log («گردش کارتن», owner 2026-12-22), latest first: purchases, orders packed and unpacked, and counts.
 * «اصلاح موجودی» sets the stock to what is on the shelf; rows are never changed.
 */
final class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'گردش کارتن';

    protected static ?string $modelLabel = 'گردش';

    protected static ?string $pluralModelLabel = 'گردش کارتن';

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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['creator', 'order'])->reorder()->orderByDesc(ShippingBoxMovement::COLUMN_ID))
            ->description('موجودی از اولین خرید یا شمارش این کارتن حساب می‌شود. هر سفارش هنگام بسته‌بندی کارتن برمی‌دارد و اگر پیش از ارسال لغو شود، کارتن برمی‌گردد.')
            ->emptyStateHeading('موجودی این کارتن هنوز شمارش نشده')
            ->columns([
                IdColumn::make(),
                TextColumn::make(ShippingBoxMovement::COLUMN_CREATED_AT)->label('زمان')->jalaliDateTime(), // @phpstan-ignore method.notFound (macro, AdminPanelProvider)
                TextColumn::make(ShippingBoxMovement::COLUMN_REASON)
                    ->label('علت')
                    ->badge()
                    ->formatStateUsing(fn (BoxMovementReason $state): string => $state->label())
                    ->color(fn (BoxMovementReason $state): string => $state->color()),
                TextColumn::make(ShippingBoxMovement::COLUMN_QUANTITY)
                    ->label('تغییر')
                    ->formatStateUsing(fn (int $state): string => ($state > 0 ? '+' : '').PersianDigits::toPersian((string) $state))
                    ->color(fn (int $state): string => $state < 0 ? 'danger' : 'success'),
                TextColumn::make('order.number')
                    ->label('سفارش')
                    ->placeholder('—')
                    ->url(fn (ShippingBoxMovement $record): ?string => $record->getOrderId() === null ? null : OrderResource::getUrl('view', ['record' => $record->getOrderId()])),
                TextColumn::make(ShippingBoxMovement::COLUMN_NOTE)->label('توضیح')->placeholder('—')->wrap(),
                TextColumn::make('creator.name')->label('ثبت‌کننده')->placeholder('سیستم'),
            ])
            ->filters([
                SelectFilter::make(ShippingBoxMovement::COLUMN_REASON)->label('علت')->options(BoxMovementReason::options()),
            ])
            ->headerActions([
                Action::make('count')
                    ->label('اصلاح موجودی')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->color('gray')
                    ->visible(fn (): bool => auth('admin')->user()?->can('update', $this->getOwnerRecord()) ?? false)
                    ->modalHeading(fn (): string => 'اصلاح موجودی '.$this->box()->getName())
                    ->modalDescription('تعداد کارتن‌هایی که الان در انبار هست را وارد کنید؛ اختلاف با موجودی فعلی در گردش ثبت می‌شود. برای شروع شمارش کارتن‌هایی که از قبل داریم هم همین را بزنید.')
                    ->schema([
                        TextInput::make('counted')->label('تعداد شمارش‌شده')->numeric()->integer()->minValue(0)->maxValue(100_000)->required(),
                        TextInput::make('note')->label('توضیح')->maxLength(500),
                    ])
                    ->action(function (array $data, CountShippingBoxStock $count): void {
                        $_ = $count($this->box()->getId(), (int) $data['counted'], $data['note'] ?? null, (int) auth('admin')->id());
                        $this->dispatch('box-stock-changed');
                        Notification::make()->title('موجودی اصلاح شد.')->success()->send();
                    }),
            ]);
    }

    private function box(): ShippingBox
    {
        /** @var ShippingBox */
        return $this->getOwnerRecord();
    }
}
