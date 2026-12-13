<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Widgets;

use App\Modules\Orders\Filament\Resources\Orders\OrderResource;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shipping\Enums\TipaxParcelStage;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use App\Modules\Shipping\Exceptions\TipaxRequestFailed;
use App\Modules\Shipping\Queries\TipaxDashboard;
use App\Modules\Shipping\ShippingServiceProvider;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

/**
 * «مرسوله‌های تیپاکس در راه» on the admin dashboard, for staff who see orders: each box still out with its order
 * number, Tipax tracking codes, where Tipax says it is and whether it is stuck; super admins can open what each
 * parcel cost at Tipax («جزئیات هزینه»).
 */
final class TipaxParcelsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth('admin')->user()?->can('ViewAny:Order') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('مرسوله‌های تیپاکس در راه')
            ->description(fn (): string => $this->description())
            ->records(fn (?string $search): array => $this->records($search))
            ->columns([
                TextColumn::make('order_number')
                    ->label('سفارش')
                    ->url(fn (array $record): string => OrderResource::getUrl('view', ['record' => $record['order_id']]), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->searchable(),
                TextColumn::make('kind')
                    ->label('نوع')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => TipaxShipmentKind::from($state)->label())
                    ->color(fn (string $state): string => $state === TipaxShipmentKind::Return->value ? 'warning' : 'gray'),
                TextColumn::make('tracking_codes')
                    ->label('کد رهگیری تیپاکس')
                    ->listWithLineBreaks()
                    ->copyable()
                    ->searchable(),
                TextColumn::make('stage')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === null ? 'نامشخص' : TipaxParcelStage::from($state)->label())
                    ->color(fn (?string $state): string => match ($state) {
                        TipaxParcelStage::PickedUp->value => 'info',
                        TipaxParcelStage::AwaitingPickup->value => 'warning',
                        TipaxParcelStage::SentBack->value => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (array $record): ?string => $record['is_stuck'] ? 'گیرکرده' : null)
                    ->placeholder('نامشخص'),
                TextColumn::make('status')
                    ->label('آخرین وضعیت در تیپاکس')
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('registered_at')
                    ->label('ثبت در تیپاکس')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : JalaliDate::display(Carbon::parse($state), 'j F، H:i')),
            ])
            ->recordActions([
                Action::make('priceDetail')
                    ->label('جزئیات هزینه')
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->visible(fn (): bool => auth('admin')->user()?->can(ShippingServiceProvider::VIEW_TIPAX_ACCOUNT) ?? false)
                    ->modalHeading(fn (array $record): string => 'هزینه تیپاکس سفارش '.$record['order_number'])
                    ->modalContent(fn (array $record): View => view('shipping::filament.tipax-price-detail', ['parcels' => $this->priceDetails($record['tracking_codes'])]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن'),
            ])
            ->headerActions([
                Action::make('refresh')
                    ->label('به‌روزرسانی از تیپاکس')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->action(fn () => app(TipaxDashboard::class)->forget()),
            ])
            ->emptyStateHeading('مرسوله‌ای در راه نیست')
            ->emptyStateDescription('سفارش‌های ثبت‌شده در تیپاکس در '.TipaxDashboard::DAYS.' روز گذشته که هنوز تحویل نشده‌اند اینجا می‌آیند.')
            ->emptyStateIcon(Heroicon::OutlinedTruck);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function records(?string $search): array
    {
        $records = [];
        $search = trim((string) $search);

        foreach (app(TipaxDashboard::class)->parcels()['parcels'] as $parcel) {
            if ($search !== '' && ! str_contains($parcel['order_number'].' '.implode(' ', $parcel['tracking_codes']), $search)) {
                continue;
            }

            $records[$parcel['id']] = $parcel;
        }

        return $records;
    }

    /**
     * Each parcel's cost lines at Tipax, or null for a parcel Tipax did not answer for.
     *
     * @param  list<string>  $trackingCodes
     * @return array<string, array<string, int>|null>
     */
    private function priceDetails(array $trackingCodes): array
    {
        $details = [];

        foreach ($trackingCodes as $code) {
            try {
                $details[$code] = app(TipaxDashboard::class)->priceDetail($code);
            } catch (TipaxRequestFailed) {
                $details[$code] = null;
            }
        }

        return $details;
    }

    private function description(): string
    {
        $parcels = app(TipaxDashboard::class)->parcels();
        $checkedAt = 'به‌روز شده '.JalaliDate::display(Carbon::parse($parcels['checked_at']), 'H:i');

        return $parcels['tracked'] ? $checkedAt : 'تیپاکس پاسخ نداد؛ وضعیت‌ها نامشخص است. '.$checkedAt;
    }
}
