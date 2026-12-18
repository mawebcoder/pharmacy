<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Widgets;

use App\Modules\Orders\Filament\Resources\Orders\OrderResource;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shipping\Data\ParcelStatusData;
use App\Modules\Shipping\Enums\TipaxParcelStage;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use App\Modules\Shipping\Exceptions\TipaxRequestFailed;
use App\Modules\Shipping\Queries\ParcelTrackingStatus;
use App\Modules\Shipping\Queries\TipaxDashboard;
use App\Modules\Shipping\ShippingServiceProvider;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

/**
 * «مرسوله‌های تیپاکس در راه» on «تیپاکس» in «ارسال» (TipaxPage), for staff who see orders: each box still out with its order
 * number, Tipax tracking codes, where Tipax says it is and whether it is stuck, and the last answer of «استعلام» for
 * a box to the customer in its own column («نتیجه استعلام», as on the order page; owner 2026-12-13); super admins can
 * open what each parcel cost at Tipax («جزئیات هزینه»).
 */
final class TipaxParcelsWidget extends TableWidget
{
    protected static bool $isDiscovered = false;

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
                TextColumn::make('inquiry')
                    ->label('نتیجه استعلام')
                    ->html()
                    ->state(fn (array $record): ?string => $record['inquiry'])
                    ->placeholder('هنوز استعلام نشده')
                    ->wrap(),
                TextColumn::make('registered_at')
                    ->label('ثبت در تیپاکس')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : JalaliDate::display(Carbon::parse($state), 'j F، H:i')),
            ])
            ->recordActions([
                // Tipax's BriefTracking for each of the order's codes now, kept for the order pages too (owner, 2026-12-13, 2026-12-18).
                Action::make('inquire')
                    ->label('استعلام')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->visible(fn (array $record): bool => $record['kind'] === TipaxShipmentKind::Outbound->value)
                    ->action(fn (array $record) => $this->inquire((int) $record['order_id'], array_values($record['tracking_codes']))),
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
        $parcels = app(TipaxDashboard::class)->parcels()['parcels'];
        $answers = app(ParcelTrackingStatus::class)->savedForOrders(array_values(array_unique(array_column($parcels, 'order_id'))));

        foreach ($parcels as $parcel) {
            if ($search !== '' && ! str_contains($parcel['order_number'].' '.implode(' ', $parcel['tracking_codes']), $search)) {
                continue;
            }

            // One answer per box of this registration (owner, 2026-12-18).
            $ownAnswers = $parcel['kind'] === TipaxShipmentKind::Outbound->value
                ? array_values(array_filter($answers[$parcel['order_id']] ?? [], fn (array $answer): bool => in_array($answer['tracking_code'], $parcel['tracking_codes'], true)))
                : [];
            $records[$parcel['id']] = [...$parcel, 'inquiry' => $ownAnswers === [] ? null : implode('', array_map(
                fn (array $answer): string => $this->inquiryHtml($answer['parcel'], count($parcel['tracking_codes']) > 1 ? $answer['tracking_code'] : null),
                $ownAnswers,
            ))];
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

    /**
     * @param  list<string>  $codes
     */
    private function inquire(int $orderId, array $codes): void
    {
        if ($codes === []) {
            Notification::make()->warning()->title('این سفارش کد رهگیری ندارد.')->send();

            return;
        }

        $statuses = [];

        foreach ($codes as $code) {
            try {
                $statuses[] = app(ParcelTrackingStatus::class)->checkNow($orderId, $code)->status ?? 'نامشخص';
            } catch (TipaxRequestFailed $failed) {
                Notification::make()->danger()->title('تیپاکس پاسخ نداد.')->body($failed->getMessage())->send();

                return;
            }
        }

        $this->flushCachedTableRecords();
        Notification::make()->success()->title('وضعیت مرسوله: '.implode('، ', array_unique($statuses)))->send();
    }

    private function inquiryHtml(ParcelStatusData $parcel, ?string $trackingCode = null): string
    {
        $details = array_filter([
            $parcel->destinationCity === null ? null : 'مقصد: '.e($parcel->destinationCity),
            $parcel->branch === null ? null : 'نمایندگی: '.e($parcel->branch),
            $parcel->deliveredAt === null ? null : 'تحویل: <bdi dir="ltr">'.e(PersianDigits::toPersian($parcel->deliveredAt)).'</bdi>',
        ]);

        return ($trackingCode === null ? '' : '<div class="text-xs text-gray-500" dir="ltr">'.e($trackingCode).'</div>')
            .'<div class="font-medium">'.e($parcel->status ?? 'نامشخص').'</div>'
            .($details === [] ? '' : '<div class="text-xs text-gray-500">'.implode(' · ', $details).'</div>')
            .($parcel->syncedAt === null ? '' : '<div class="text-xs text-gray-500">'.e(JalaliDate::display($parcel->syncedAt, 'j F، H:i')).'</div>');
    }

    private function description(): string
    {
        $parcels = app(TipaxDashboard::class)->parcels();
        $checkedAt = 'به‌روز شده '.JalaliDate::display(Carbon::parse($parcels['checked_at']), 'H:i');

        return $parcels['tracked'] ? $checkedAt : 'تیپاکس پاسخ نداد؛ وضعیت‌ها نامشخص است. '.$checkedAt;
    }
}
