<?php

declare(strict_types=1);

namespace App\Modules\Orders\Filament\Resources\Orders\Schemas;

use App\Modules\Cart\Enums\CouponType;
use App\Modules\Identity\Queries\AdminNames;
use App\Modules\Identity\Support\AddressText;
use App\Modules\Orders\Enums\OrderSource;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Enums\SourcingStatus;
use App\Modules\Orders\Filament\Resources\Purchases\OrderPurchaseResource;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderPurchaseItem;
use App\Modules\Orders\Models\OrderStatusLog;
use App\Modules\Orders\Queries\OrderPaymentLink;
use App\Modules\Orders\Queries\OrderReturns;
use App\Modules\Orders\Support\PurchaseMargin;
use App\Modules\Payments\Filament\Resources\Refunds\RefundResource;
use App\Modules\Payments\Queries\OrderPayments;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Actions\PackOrder;
use App\Modules\Shipping\Data\ParcelStatusData;
use App\Modules\Shipping\Queries\OrderParcels;
use App\Modules\Shipping\Queries\ParcelTrackingStatus;
use Closure;
use Filament\Actions\Action;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * An order's page (roadmap S24), built only from the order's own copies (owner, 2026-11-14): the summary, the items
 * with what we paid the supplier and the margin, the totals, the customer and address snapshots, and the status
 * history. Never from the live product, price, coupon, address or customer.
 */
final class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('خلاصه سفارش')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                ->schema([
                    TextEntry::make(Order::COLUMN_NUMBER)->label('شماره سفارش')->copyable()->weight('bold')->extraAttributes(['dir' => 'ltr']),
                    TextEntry::make(Order::COLUMN_STATUS)
                        ->label('وضعیت')
                        ->badge()
                        ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                        ->color(fn (OrderStatus $state): string => $state->color()),
                    TextEntry::make(Order::COLUMN_PAYMENT_STATUS)
                        ->label('پرداخت')
                        ->badge()
                        ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                        ->color(fn (PaymentStatus $state): string => $state->color()),
                    TextEntry::make(Order::COLUMN_SOURCING_STATUS)
                        ->label('تأمین سفارش')
                        ->badge()
                        ->state(fn (Order $record): string => $record->getSourcingStatus()?->label() ?? SourcingStatus::NONE_LABEL)
                        ->color(fn (Order $record): string => $record->getSourcingStatus()?->color() ?? 'gray')
                        ->url(fn (Order $record): ?string => $record->getPurchase() === null ? null : OrderPurchaseResource::getUrl('view', ['record' => $record->getPurchase()->getId()]))
                        ->visible(fn (Order $record): bool => $record->getStatus()->isPurchase() || $record->getPurchase() !== null),
                    // Before shipping; once there is a code it is in «مرسوله».
                    TextEntry::make(Order::COLUMN_TRACKING_CODE)
                        ->label('کد رهگیری مرسوله')
                        ->placeholder('هنوز ثبت نشده')
                        ->visible(fn (Order $record): bool => blank($record->getTrackingCode())),
                    // Where it was placed and by whom, and a panel order's discount and payment link (owner, 2026-11-19).
                    TextEntry::make(Order::COLUMN_SOURCE)
                        ->label('ثبت در')
                        ->badge()
                        ->formatStateUsing(fn (OrderSource $state): string => $state->label())
                        ->color(fn (OrderSource $state): string => $state->color())
                        ->helperText(fn (Order $record): ?string => $record->getCreatedByAdminId() === null ? null : 'توسط '.(app(AdminNames::class)->for([$record->getCreatedByAdminId()])[$record->getCreatedByAdminId()] ?? 'مدیر')),
                    TextEntry::make(Order::COLUMN_MANUAL_DISCOUNT)
                        ->label('تخفیف دستی')
                        ->formatStateUsing(fn (int $state): string => Toman::format($state))
                        ->helperText(fn (Order $record): ?string => $record->getManualDiscountReason())
                        ->visible(fn (Order $record): bool => $record->getManualDiscount() > 0),
                    TextEntry::make('payment_link')
                        ->label('لینک پرداخت')
                        ->state(fn (Order $record): ?string => app(OrderPaymentLink::class)->for($record))
                        ->copyable()
                        ->copyMessage('لینک پرداخت کپی شد.')
                        ->limit(48)
                        ->extraAttributes(['dir' => 'ltr'])
                        ->helperText(fn (Order $record): ?string => $record->getExpiresAt() === null ? null : 'معتبر تا '.JalaliDate::display($record->getExpiresAt(), 'j F، H:i'))
                        ->visible(fn (Order $record): bool => $record->canBePaid())
                        ->columnSpan(['md' => 2]),
                    // The order's money and refunds (owner, 2026-11-19), each refund opening its page in «بازگشت وجه‌ها».
                    TextEntry::make('money')
                        ->label('حساب سفارش')
                        ->state(function (Order $record): string {
                            $balance = app(OrderPayments::class)->balance($record->getId());

                            return 'پرداخت: '.Toman::format($balance['paid']).' · بازگشت داده‌شده: '.Toman::format($balance['refunded']).' · در انتظار تأیید: '.Toman::format($balance['refund_waiting'])
                                .($record->getDifferenceDue() > 0 ? ' · بدهی مشتری: '.Toman::format($record->getDifferenceDue()) : '');
                        })
                        ->visible(fn (Order $record): bool => $record->getPaidAt() !== null)
                        ->columnSpan(['md' => 2]),
                    TextEntry::make('refunds')
                        ->label('بازگشت وجه‌ها')
                        ->state(fn (Order $record): array => array_map(
                            fn (array $refund): string => '<a href="'.e(RefundResource::getUrl('view', ['record' => $refund['id']])).'" class="text-primary-600 underline">'
                                .e(Toman::format($refund['amount']).' · '.$refund['status'].($refund['source'] === null ? '' : ' · '.$refund['source'])).'</a>',
                            app(OrderPayments::class)->refunds($record->getId()),
                        ))
                        ->html()
                        ->listWithLineBreaks()
                        ->visible(fn (Order $record): bool => app(OrderPayments::class)->refunds($record->getId()) !== [])
                        ->columnSpan(['md' => 2]),
                    // Returns (S27, owner 2026-11-19): full or partial, the refund and Tipax's price for the way back, over the open ones.
                    TextEntry::make('return_scope')
                        ->label('مرجوعی')
                        ->badge()
                        ->state(fn (Order $record): ?string => app(OrderReturns::class)->scope($record)?->label())
                        ->color(fn (Order $record): string => app(OrderReturns::class)->scope($record)?->color() ?? 'gray')
                        ->visible(fn (Order $record): bool => app(OrderReturns::class)->scope($record) !== null),
                    TextEntry::make('return_refund')
                        ->label('مبلغ بازگشتی مرجوعی')
                        ->state(fn (Order $record): string => Toman::format(app(OrderReturns::class)->totals($record)['refund']))
                        ->weight('bold')
                        ->visible(fn (Order $record): bool => app(OrderReturns::class)->scope($record) !== null),
                    TextEntry::make('return_shipping')
                        ->label('هزینه ارسال مرجوعی (تیپاکس)')
                        ->state(fn (Order $record): ?string => ($price = app(OrderReturns::class)->totals($record)['return_shipping']) === null ? null : Toman::format($price))
                        ->placeholder('قیمت گرفته نشد')
                        ->visible(fn (Order $record): bool => app(OrderReturns::class)->scope($record) !== null),
                    TextEntry::make('payment_reference')
                        ->label('کد پیگیری پرداخت')
                        ->state(fn (Order $record): ?string => app(OrderPayments::class)->paidReference($record->getId()))
                        ->copyable()
                        ->placeholder('—')
                        ->extraAttributes(['dir' => 'ltr']),
                    self::date(Order::COLUMN_PAID_AT, 'پرداخت'),
                    self::date(Order::COLUMN_PLACED_AT, 'ثبت'),
                    self::date(Order::COLUMN_DELIVERED_AT, 'تحویل'),
                    self::date(Order::COLUMN_CANCELLED_AT, 'لغو'),
                    self::date(Order::COLUMN_EXPIRES_AT, 'مهلت پرداخت')->visible(fn (Order $record): bool => $record->getStatus() === OrderStatus::Pending),
                    self::date(Order::COLUMN_REFUNDED_AT, 'بازگشت وجه')->visible(fn (Order $record): bool => $record->getRefundedAt() !== null),
                    TextEntry::make(Order::COLUMN_REFUND_REFERENCE)
                        ->label('شماره پیگیری بازگشت وجه')
                        ->copyable()
                        ->extraAttributes(['dir' => 'ltr'])
                        ->visible(fn (Order $record): bool => $record->getRefundReference() !== null),
                    TextEntry::make(Order::COLUMN_REFUND_ITEMS_AMOUNT)
                        ->label('بازگشت وجه کالاها')
                        ->formatStateUsing(fn (int $state): string => Toman::format($state))
                        ->visible(fn (Order $record): bool => $record->getRefundItemsAmount() !== null),
                    TextEntry::make(Order::COLUMN_REFUND_SHIPPING_AMOUNT)
                        ->label('بازگشت وجه هزینه ارسال')
                        ->formatStateUsing(fn (int $state): string => Toman::format($state))
                        ->visible(fn (Order $record): bool => $record->getRefundShippingAmount() !== null),
                ]),

            self::parcelStatusSection(),
            Section::make('اقلام')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('items')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('')->width('56px'),
                            TableColumn::make('کالا'),
                            TableColumn::make('تعداد'),
                            TableColumn::make('قیمت پایه'),
                            TableColumn::make('تخفیف حراج'),
                            TableColumn::make('تخفیف کوپن'),
                            TableColumn::make('پرداختی مشتری'),
                            TableColumn::make('تأمین‌کننده'),
                            TableColumn::make('قیمت خرید'),
                            TableColumn::make('سود ناخالص'),
                        ])
                        ->schema([
                            ImageEntry::make(OrderItem::COLUMN_IMAGE_URL)->imageSize(40)->checkFileExistence(false)->placeholder('—'),
                            TextEntry::make(OrderItem::COLUMN_PRODUCT_NAME)
                                ->helperText(fn (OrderItem $record): string => trim(($record->getVariantTitle() ?? '').' · '.$record->getSku(), ' ·')),
                            TextEntry::make(OrderItem::COLUMN_QUANTITY)->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state)),
                            TextEntry::make(OrderItem::COLUMN_LIST_PRICE)->formatStateUsing(fn (int $state): string => Toman::format($state))->helperText(fn (OrderItem $record): string => 'هر واحد · '.self::printedNote($record)),
                            self::perUnitAndTotal(OrderItem::COLUMN_HARAJ_DISCOUNT_UNIT, fn (OrderItem $record): int => $record->getHarajDiscountTotal()),
                            self::perUnitAndTotal(OrderItem::COLUMN_COUPON_DISCOUNT_UNIT, fn (OrderItem $record): int => $record->getCouponDiscountTotal()),
                            self::perUnitAndTotal(OrderItem::COLUMN_PAID_UNIT, fn (OrderItem $record): int => $record->getPaidTotal())->weight('bold'),
                            TextEntry::make(OrderItem::COLUMN_PROVIDER_NAME)->placeholder('قیمت درج‌شده'),
                            TextEntry::make(OrderItem::COLUMN_UNIT_COST)
                                ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Toman::format($state))
                                ->helperText(fn (OrderItem $record): ?string => $record->getUnitCost() === null ? null : self::printedNote($record))
                                ->placeholder('—'),
                            TextEntry::make('margin')
                                ->state(fn (OrderItem $record): ?int => PurchaseMargin::itemMargin($record->getOrder(), $record) ?? self::itemMargin($record))
                                ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Toman::format($state))
                                ->color(fn (?int $state): ?string => $state !== null && $state < 0 ? 'danger' : null)
                                ->helperText(fn (OrderItem $record): ?string => PurchaseMargin::itemMargin($record->getOrder(), $record) !== null
                                    ? 'نهایی: '.PurchaseMargin::percentLabel($record->getCommissionPercent()).' روی خرید '.Toman::format((int) $record->getPurchaseCost())
                                    : (self::itemMargin($record) !== null ? 'برآورد هنگام خرید مشتری' : null))
                                ->placeholder('—'),
                        ]),
                    Grid::make(['default' => 2, 'md' => 5])->schema([
                        self::money(Order::COLUMN_SUBTOTAL, 'جمع کالاها'),
                        TextEntry::make(Order::COLUMN_DISCOUNT_TOTAL)
                            ->label('تخفیف')
                            ->formatStateUsing(fn (int $state): string => $state > 0 ? Toman::format($state) : '—')
                            ->helperText(fn (Order $record): ?string => $record->getCouponCode() !== null ? 'کد تخفیف '.$record->getCouponCode() : null),
                        TextEntry::make(Order::COLUMN_SHIPPING_TOTAL)
                            ->label('هزینه ارسال')
                            ->formatStateUsing(fn (int $state): string => $state > 0 ? Toman::format($state) : 'رایگان')
                            ->helperText(fn (Order $record): ?string => self::shippingDiscountNote($record) ?? self::shippingBreakdownNote($record)),
                        self::money(Order::COLUMN_TOTAL, 'مبلغ پرداختی')->weight('bold'),
                        TextEntry::make('gross_margin')
                            ->label(fn (Order $record): string => PurchaseMargin::orderMargin($record) !== null ? 'سود نهایی اقلام' : 'سود ناخالص اقلام (برآورد)')
                            ->state(fn (Order $record): ?int => PurchaseMargin::orderMargin($record) ?? self::orderMargin($record))
                            ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Toman::format($state))
                            ->color(fn (?int $state): ?string => $state !== null && $state < 0 ? 'danger' : null)
                            ->helperText(fn (Order $record): string => PurchaseMargin::orderMargin($record) !== null
                                ? PurchaseMargin::percentLabel($record->getPurchase()?->getCommissionPercent()).' · پرداختی مشتری برای کالاها منهای هزینه سند خرید ('.Toman::format($record->getPurchase()?->getTotalCost() ?? 0).')'
                                : 'با قیمت تأمین‌کننده هنگام خرید مشتری؛ بدون اقلامی که قیمت خرید ندارند')
                            ->placeholder('—'),
                    ]),
                ]),

            self::officialInvoiceSection(),

            self::couponSection(),

            self::purchaseSection(),

            self::parcelsSection(),

            Section::make('مشتری و ارسال')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextEntry::make('customer')
                        ->label('مشتری')
                        ->state(fn (Order $record): string => trim(($record->getCustomerSnapshot()['name'] ?? '').' · '.PersianDigits::toPersian((string) ($record->getCustomerSnapshot()['mobile'] ?? '')), ' ·') ?: '—'),
                    TextEntry::make('receiver')
                        ->label('گیرنده')
                        ->state(fn (Order $record): string => trim(($record->getAddressSnapshot()['receiver_name'] ?? '').' · '.PersianDigits::toPersian((string) ($record->getAddressSnapshot()['receiver_mobile'] ?? '')), ' ·') ?: '—'),
                    TextEntry::make('address')
                        ->label('نشانی')
                        ->state(fn (Order $record): string => AddressText::from($record->getAddressSnapshot())->line())
                        ->columnSpanFull(),
                    TextEntry::make('postal_code')
                        ->label('کد پستی')
                        ->state(fn (Order $record): string => PersianDigits::toPersian((string) ($record->getAddressSnapshot()['postal_code'] ?? '')) ?: '—'),
                    TextEntry::make(Order::COLUMN_SHIPPING_METHOD)
                        ->label('روش ارسال')
                        ->formatStateUsing(fn (string $state, Order $record): string => match ($state) {
                            'own_courier' => 'پیک فروشگاه',
                            'tipax' => (string) ($record->getShippingQuoteSnapshot()['label'] ?? 'تیپاکس'),
                            default => (string) ($record->getShippingQuoteSnapshot()['label'] ?? 'ارسال'),
                        }.(($record->getShippingQuoteSnapshot()['is_estimate'] ?? false) ? ' (قیمت تخمینی)' : '')),
                    TextEntry::make(Order::COLUMN_SHIPPING_PRICE)
                        ->label('هزینه ارسال')
                        ->formatStateUsing(fn (int $state, Order $record): string => $record->getShippingTotal() > 0 ? Toman::format($record->getShippingTotal()) : 'رایگان')
                        ->helperText(fn (Order $record): ?string => self::shippingDiscountNote($record) ?? self::shippingBreakdownNote($record)),
                    TextEntry::make(Order::COLUMN_CUSTOMER_NOTE)->label('توضیح مشتری')->placeholder('—')->columnSpanFull(),
                    TextEntry::make(Order::COLUMN_ADMIN_NOTE)->label('یادداشت مدیر')->placeholder('—')->columnSpanFull(),
                ]),

            Section::make('تاریخچه وضعیت')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('statusLogs')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('زمان'),
                            TableColumn::make('تغییر'),
                            TableColumn::make('توسط'),
                            TableColumn::make('توضیح'),
                        ])
                        ->schema([
                            TextEntry::make(OrderStatusLog::COLUMN_CREATED_AT)->jalaliDateTime(), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                            TextEntry::make(OrderStatusLog::COLUMN_TO_STATUS)
                                ->state(fn (OrderStatusLog $record): string => ($record->getFromStatus()?->label() ?? 'ثبت سفارش').' ← '.$record->getToStatus()->label()),
                            TextEntry::make(OrderStatusLog::COLUMN_ACTOR_TYPE)
                                ->state(fn (OrderStatusLog $record): string => $record->getActorType()->label().($record->getActorId() !== null ? ' #'.PersianDigits::toPersian($record->getActorId()) : '')),
                            TextEntry::make(OrderStatusLog::COLUMN_NOTE)->placeholder('—'),
                        ]),
                ]),
        ]);
    }

    /**
     * «فاکتور رسمی» (owner, 2026-12-19): the customer asked for an official invoice at checkout; staff print it with
     * «چاپ فاکتور» (made out to this buyer), stamp it and send it with the parcel. Every other invoice is digital only.
     */
    private static function officialInvoiceSection(): Section
    {
        return Section::make('فاکتور رسمی درخواست شده')
            ->key('official_invoice')
            ->icon(Heroicon::OutlinedDocumentText)
            ->iconColor('warning')
            ->description('فاکتور را با «چاپ فاکتور» چاپ کنید، مهر بزنید و همراه بسته بفرستید.')
            ->columnSpanFull()
            ->columns(['default' => 1, 'md' => 4])
            ->visible(fn (Order $record): bool => $record->getOfficialInvoice() !== null)
            ->schema([
                TextEntry::make('official_legal_name')
                    ->label('نام شرکت یا سازمان')
                    ->state(fn (Order $record): ?string => $record->getOfficialInvoice()?->legalName),
                TextEntry::make('official_national_id')
                    ->label('شناسه ملی')
                    ->copyable()
                    ->state(fn (Order $record): ?string => $record->getOfficialInvoice()?->nationalId)
                    ->extraAttributes(['dir' => 'ltr']),
                TextEntry::make('official_economic_code')
                    ->label('کد اقتصادی')
                    ->copyable()
                    ->state(fn (Order $record): ?string => $record->getOfficialInvoice()?->economicCode)
                    ->placeholder('—')
                    ->extraAttributes(['dir' => 'ltr']),
                TextEntry::make('official_phone')
                    ->label('شماره تماس')
                    ->state(fn (Order $record): ?string => $record->getOfficialInvoice()?->phone)
                    ->placeholder('—')
                    ->extraAttributes(['dir' => 'ltr']),
            ]);
    }

    /**
     * Each box's code and Tipax's last answer for it (owner, 2026-12-18): asked at most once an hour while on its way,
     * else the last answer.
     *
     * @return list<array{tracking_code: string, label: string, status: string, status_color: string, destination: string|null, branch: string|null, delivered_at: string|null, synced_at: string|null}>
     */
    private static function trackedParcels(Order $record): array
    {
        $parcels = app(ParcelTrackingStatus::class);
        $codes = app(OrderParcels::class)->trackingCodes($record->getId(), $record->getTrackingCode());
        $tracked = $record->getStatus() === OrderStatus::OnTheWay
            ? $parcels->forAll($record->getId(), $codes)
            : $parcels->savedAll($record->getId(), $codes);

        return array_map(fn (array $row, int $index): array => [
            'tracking_code' => $row['tracking_code'],
            'label' => count($tracked) > 1 ? 'بسته '.PersianDigits::toPersian($index + 1) : 'کد رهگیری',
            'status' => $row['parcel']->status ?? 'هنوز استعلام نشده',
            'status_color' => match (true) {
                ($parcel = $row['parcel']) === null => 'gray',
                $parcel->isDelivered() => 'success',
                $parcel->deliveredAt !== null => 'danger',
                $parcel->status === ParcelStatusData::AWAITING_PICKUP => 'warning',
                default => 'info',
            },
            'destination' => $row['parcel']?->destinationCity,
            'branch' => $row['parcel']?->branch,
            'delivered_at' => $row['parcel']?->deliveredAt === null ? null : PersianDigits::toPersian($row['parcel']->deliveredAt),
            'synced_at' => $row['parcel']?->syncedAt === null ? null : JalaliDate::display($row['parcel']->syncedAt, 'j F Y، H:i'),
        ], $tracked, array_keys($tracked));
    }

    /**
     * «مرسوله» (owner, 2026-12-13): the tracking code and Tipax's state of the parcel, as on the customer's order page;
     * one row per box when the order went in several (owner, 2026-12-18); «استعلام از تیپاکس» asks at once.
     */
    private static function parcelStatusSection(): Section
    {
        return Section::make('مرسوله')
            ->key('parcel_status')
            ->icon(Heroicon::OutlinedTruck)
            ->columnSpanFull()
            ->visible(fn (Order $record): bool => filled($record->getTrackingCode()))
            ->schema([
                RepeatableEntry::make('tracked_parcels')
                    ->hiddenLabel()
                    ->state(fn (Order $record): array => self::trackedParcels($record))
                    ->contained(false)
                    ->columns(['default' => 1, 'md' => 3, 'xl' => 6])
                    ->schema([
                        TextEntry::make('tracking_code')
                            ->label(fn (Get $get): string => (string) $get('label'))
                            ->copyable()
                            ->weight('bold')
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('status')
                            ->label('وضعیت در تیپاکس')
                            ->badge()
                            ->color(fn (Get $get): string => (string) $get('status_color')),
                        TextEntry::make('destination')->label('مقصد')->placeholder('—'),
                        TextEntry::make('branch')->label('نمایندگی')->placeholder('—'),
                        TextEntry::make('delivered_at')->label('زمان تحویل')->placeholder('—'),
                        TextEntry::make('synced_at')->label('آخرین استعلام')->placeholder('—'),
                    ]),
            ]);
    }

    /**
     * How the paid order is packed (S31, owner 2026-11-17): each parcel's box with its sizes and weight, the items in
     * it, and the parcel's weight with the box (6 kg at most); «بسته‌بندی دوباره» repacks with today's boxes and SKUs'
     * snapshots while the order is paid or processing.
     */
    private static function parcelsSection(): Section
    {
        return Section::make('بسته‌ها')
            ->key('parcels')
            ->columnSpanFull()
            ->visible(fn (Order $record): bool => $record->getPaidAt() !== null)
            ->headerActions([
                Action::make('repack')
                    ->label('بسته‌بندی دوباره')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->visible(fn (Order $record): bool => in_array($record->getStatus(), [OrderStatus::Paid, OrderStatus::Processing], true)
                        && (auth('admin')->user()?->can('Update:Order') ?? false))
                    ->requiresConfirmation()
                    ->modalDescription('بسته‌ها با کارتن‌ها و ظرفیت‌های فعلی دوباره چیده می‌شوند.')
                    ->action(function (Order $record, PackOrder $packOrder): void {
                        $_ = $packOrder($record->getId());
                        Notification::make()->success()->title('بسته‌بندی دوباره انجام شد.')->send();
                    }),
            ])
            ->schema([
                TextEntry::make('parcels')
                    ->hiddenLabel()
                    ->html()
                    ->state(fn (Order $record): string => self::parcelsHtml(app(OrderParcels::class)->for($record->getId()))),
            ]);
    }

    /**
     * @param  list<array{sequence: int, box: string|null, sizes: string|null, box_weight_g: int, items: list<array{title: string, quantity: int}>, items_weight_g: int, total_weight_g: int, content: string, is_estimate: bool}>  $parcels
     */
    private static function parcelsHtml(array $parcels): string
    {
        if ($parcels === []) {
            return '<span class="text-gray-500">هنوز بسته‌بندی نشده است؛ چند لحظه بعد از پرداخت انجام می‌شود.</span>';
        }

        $grams = fn (int $grams): string => PersianDigits::toPersian(number_format($grams)).' گرم';
        $html = '<div class="space-y-3">';

        foreach ($parcels as $parcel) {
            $box = $parcel['box'] === null
                ? '<span class="text-danger-600">هیچ کارتنی جا نمی‌دهد؛ دستی بسته‌بندی کنید</span>'
                : e($parcel['box']).' ('.e((string) $parcel['sizes']).'، '.$grams($parcel['box_weight_g']).')';
            $items = implode('، ', array_map(fn (array $item): string => e($item['title']).' × '.PersianDigits::toPersian($item['quantity']), $parcel['items']));
            $html .= '<div class="rounded-lg border border-gray-200 p-3 dark:border-white/10">'
                .'<div class="font-bold">بسته '.PersianDigits::toPersian($parcel['sequence']).': '.$box.'</div>'
                .'<div class="mt-1 text-sm">'.$items.'</div>'
                .'<div class="mt-1 text-sm text-gray-500">وزن کالاها '.$grams($parcel['items_weight_g']).' · وزن کل '.$grams($parcel['total_weight_g']).' · '.e($parcel['content'])
                .($parcel['is_estimate'] ? ' · <span class="text-warning-600">تخمینی (وزن یا اندازه کالایی ثبت نشده)</span>' : '').'</div>'
                .'</div>';
        }

        return $html.'</div>';
    }

    /**
     * The order's purchase document (S25, owner 2026-11-16): status, edit deadline, cost, final margin and its rows,
     * read only; rows are added and received on the document's page («باز کردن سند خرید»).
     */
    private static function purchaseSection(): Section
    {
        return Section::make('سند خرید')
            ->columnSpanFull()
            ->visible(fn (Order $record): bool => $record->getStatus()->isPurchase() || $record->getPurchase() !== null)
            ->description(fn (Order $record): ?string => $record->getPurchase() === null ? 'هنوز سند خریدی ثبت نشده است؛ از دکمه «ثبت سند خرید» بالای صفحه.' : null)
            ->headerActions([
                Action::make('openPurchaseDocument')
                    ->label('باز کردن سند خرید')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->visible(fn (Order $record): bool => $record->getPurchase() !== null)
                    ->url(fn (Order $record): ?string => $record->getPurchase() === null ? null : OrderPurchaseResource::getUrl('view', ['record' => $record->getPurchase()->getId()])),
            ])
            ->schema([
                Grid::make(['default' => 2, 'md' => 5])
                    ->visible(fn (Order $record): bool => $record->getPurchase() !== null)
                    ->schema([
                        TextEntry::make('purchase_number')
                            ->label('شماره سند')
                            ->state(fn (Order $record): ?string => $record->getPurchase()?->getNumber())
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('purchase_status')
                            ->label('وضعیت سند')
                            ->badge()
                            ->state(fn (Order $record): ?string => $record->getPurchase()?->getStatus()->label())
                            ->color(fn (Order $record): string => $record->getPurchase()?->getStatus()->color() ?? 'gray'),
                        TextEntry::make('purchase_editable_until')
                            ->label('ویرایش ردیف‌ها تا')
                            ->state(fn (Order $record): ?string => ($until = $record->getPurchase()?->getEditableUntil()) === null ? null : JalaliDate::display($until, 'j F Y، H:i'))
                            ->color(fn (Order $record): ?string => $record->getPurchase()?->isLocked() ? 'danger' : null)
                            ->placeholder('تا ۴۸ ساعت پس از ثبت سند'),
                        TextEntry::make('purchase_cost')
                            ->label('هزینه خرید')
                            ->state(fn (Order $record): int => $record->getPurchase()?->getTotalCost() ?? 0)
                            ->formatStateUsing(fn (int $state): string => Toman::format($state)),
                        TextEntry::make('purchase_margin')
                            ->label('سود نهایی')
                            ->state(fn (Order $record): ?int => PurchaseMargin::orderMargin($record))
                            ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Toman::format($state))
                            ->color(fn (?int $state): ?string => $state !== null && $state < 0 ? 'danger' : null)
                            ->weight('bold')
                            ->helperText(fn (Order $record): ?string => PurchaseMargin::orderMargin($record) === null ? null : PurchaseMargin::percentLabel($record->getPurchase()?->getCommissionPercent()))
                            ->placeholder('پس از ثبت همه ردیف‌ها'),
                    ]),
                RepeatableEntry::make('purchase.items')
                    ->hiddenLabel()
                    ->visible(fn (Order $record): bool => $record->getPurchase()?->items->isNotEmpty() ?? false)
                    ->table([
                        TableColumn::make('کالا'),
                        TableColumn::make('تأمین‌کننده'),
                        TableColumn::make('تعداد'),
                        TableColumn::make('قیمت خرید واحد'),
                        TableColumn::make('جمع خرید'),
                        TableColumn::make('کمیسیون هر واحد'),
                        TableColumn::make('سود ردیف'),
                        TableColumn::make('انقضا'),
                        TableColumn::make('دریافت‌شده'),
                        TableColumn::make('کسری'),
                    ])
                    ->schema([
                        TextEntry::make('product')->state(fn (OrderPurchaseItem $record): string => $record->getOrderItem()->getProductName()),
                        TextEntry::make(OrderPurchaseItem::COLUMN_PROVIDER_NAME),
                        TextEntry::make(OrderPurchaseItem::COLUMN_QUANTITY)->formatStateUsing(fn (int $state): string => PersianDigits::toPersian($state)),
                        TextEntry::make(OrderPurchaseItem::COLUMN_UNIT_COST)
                            ->formatStateUsing(fn (int $state): string => Toman::format($state))
                            ->helperText(fn (OrderPurchaseItem $record): string => self::printedNote($record->getOrderItem()))
                            ->color(fn (OrderPurchaseItem $record): ?string => $record->getUnitCost() >= $record->getOrderItem()->getPaidUnit() ? 'danger' : null),
                        TextEntry::make('row_total')->state(fn (OrderPurchaseItem $record): int => $record->getTotalCost())->formatStateUsing(fn (int $state): string => Toman::format($state)),
                        TextEntry::make(OrderPurchaseItem::COLUMN_UNIT_COMMISSION)
                            ->formatStateUsing(fn (int $state): string => Toman::format($state))
                            ->helperText(fn (OrderPurchaseItem $record): string => PurchaseMargin::percentLabel($record->getCommissionPercent()))
                            ->color(fn (int $state): ?string => $state <= 0 ? 'danger' : null),
                        TextEntry::make(OrderPurchaseItem::COLUMN_REVENUE)
                            ->formatStateUsing(fn (int $state): string => Toman::format($state))
                            ->helperText(fn (OrderPurchaseItem $record): string => PersianDigits::toPersian($record->getCountedQuantity()).' عدد حساب‌شده')
                            ->color(fn (int $state): ?string => $state < 0 ? 'danger' : null),
                        TextEntry::make(OrderPurchaseItem::COLUMN_EXPIRY_DATE)->jalaliDate()->placeholder('—'), // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
                        TextEntry::make(OrderPurchaseItem::COLUMN_RECEIVED_QUANTITY)
                            ->formatStateUsing(fn (int $state, OrderPurchaseItem $record): string => PersianDigits::toPersian($state).' از '.PersianDigits::toPersian($record->getQuantity())),
                        TextEntry::make(OrderPurchaseItem::COLUMN_MISSING_QUANTITY)
                            ->formatStateUsing(fn (int $state): string => $state > 0 ? PersianDigits::toPersian($state) : '—')
                            ->helperText(fn (OrderPurchaseItem $record): ?string => $record->getMissingNote()),
                    ]),
            ]);
    }

    /**
     * «روی جعبه …»: the item's printed (box) price when it was bought, shown next to its prices and costs
     * (owner, 2026-12-17).
     */
    private static function printedNote(OrderItem $item): string
    {
        return 'روی جعبه '.($item->getOfficialPrice() === null ? 'ثبت نشده' : Toman::format($item->getOfficialPrice()));
    }

    /**
     * What the item earned the store before the gateway fee and shipping: what the customer paid for it (after its
     * share of the coupon) minus what we pay the supplier. Null when it was sold at the printed price without a
     * supplier cost.
     */
    public static function itemMargin(OrderItem $item): ?int
    {
        return $item->getUnitCost() === null ? null : $item->getPaidTotal() - $item->getUnitCost() * $item->getQuantity();
    }

    public static function orderMargin(Order $order): ?int
    {
        $margins = $order->items->map(fn (OrderItem $item): ?int => self::itemMargin($item))->filter(fn (?int $margin): bool => $margin !== null);

        return $margins->isEmpty() ? null : (int) $margins->sum();
    }

    private static function date(string $column, string $label): TextEntry
    {
        return TextEntry::make($column)->label($label)->jalaliDateTime()->placeholder('—'); // @phpstan-ignore method.notFound (macro from ariaieboy/filament-jalali)
    }

    /**
     * An item's amount per unit, with the item's total under it («جمع ۳ عدد: …»); «—» when there is none.
     *
     * @param  callable(OrderItem): int  $total
     */
    private static function perUnitAndTotal(string $column, callable $total): TextEntry
    {
        return TextEntry::make($column)
            ->formatStateUsing(fn (int $state): string => $state > 0 ? Toman::format($state) : '—')
            ->helperText(fn (OrderItem $record): ?string => $total($record) > 0
                ? 'جمع '.PersianDigits::toPersian($record->getQuantity()).' عدد: '.Toman::format($total($record))
                : null);
    }

    /**
     * «هزینه ارسال ۵۰٬۰۰۰ تومان، رایگان با کوپن» when shipping was discounted (owner, 2026-11-16).
     */
    /**
     * What the customer was shown the shipping is made of (owner, 2026-12-22), e.g. «کرایه تیپاکس ۴۲٬۰۰۰ تومان، …».
     */
    private static function shippingBreakdownNote(Order $record): ?string
    {
        $lines = $record->shippingBreakdown()?->lines() ?? [];

        return $lines === [] ? null : implode('، ', array_map(fn (array $line): string => $line['label'].' '.Toman::format($line['amount']), $lines));
    }

    private static function shippingDiscountNote(Order $record): ?string
    {
        if ($record->getShippingDiscount() === 0) {
            return null;
        }

        $reason = match ($record->getShippingDiscountReason()) {
            'coupon' => 'با کوپن ارسال رایگان',
            'threshold' => 'با رسیدن به حد ارسال رایگان',
            default => null,
        };

        return trim('قیمت ارسال '.Toman::format($record->getShippingPrice()).'، تخفیف '.Toman::format($record->getShippingDiscount()).' '.($reason ?? ''));
    }

    /**
     * «کد تخفیف» (owner, 2026-12-18): the coupon's rules as the order kept them when it was used (coupon_snapshot),
     * never the coupon as it is now. Shown only when the order used a coupon.
     */
    private static function couponSection(): Section
    {
        $snapshot = fn (Order $record): array => $record->getCouponSnapshot() ?? [];
        $yesNo = fn (string $key): Closure => fn (Order $record): string => ($snapshot($record)[$key] ?? false) ? 'بله' : 'خیر';

        return Section::make('کد تخفیف')
            ->columnSpanFull()
            ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
            ->visible(fn (Order $record): bool => $record->getCouponSnapshot() !== null)
            ->schema([
                TextEntry::make('coupon_code')
                    ->label('کد')
                    ->state(fn (Order $record): string => (string) ($snapshot($record)['code'] ?? $record->getCouponCode() ?? '—'))
                    ->copyable()
                    ->extraAttributes(['dir' => 'ltr']),
                TextEntry::make('coupon_type')
                    ->label('نوع')
                    ->state(fn (Order $record): string => CouponType::tryFrom((string) ($snapshot($record)['type'] ?? ''))?->label() ?? '—'),
                TextEntry::make('coupon_value')
                    ->label('مقدار')
                    ->state(fn (Order $record): string => match (CouponType::tryFrom((string) ($snapshot($record)['type'] ?? ''))) {
                        CouponType::Percent => PersianDigits::toPersian((int) ($snapshot($record)['value'] ?? 0)).'٪',
                        CouponType::Fixed => Toman::format((int) ($snapshot($record)['value'] ?? 0)),
                        default => '—',
                    }),
                TextEntry::make('coupon_max_discount')
                    ->label('سقف تخفیف')
                    ->state(fn (Order $record): string => ($snapshot($record)['max_discount'] ?? null) === null ? '—' : Toman::format((int) $snapshot($record)['max_discount'])),
                TextEntry::make('coupon_min_order_amount')
                    ->label('حداقل مبلغ سفارش')
                    ->state(fn (Order $record): string => (int) ($snapshot($record)['min_order_amount'] ?? 0) > 0 ? Toman::format((int) $snapshot($record)['min_order_amount']) : '—'),
                TextEntry::make('coupon_applies_to_sale_items')->label('روی کالاهای حراج')->state($yesNo('applies_to_sale_items')),
                TextEntry::make('coupon_first_order_only')->label('فقط اولین سفارش')->state($yesNo('first_order_only')),
                TextEntry::make('coupon_discount_total')
                    ->label('تخفیف این سفارش')
                    ->state(fn (Order $record): string => $record->getDiscountTotal() > 0 ? Toman::format($record->getDiscountTotal()) : '—'),
                TextEntry::make('coupon_categories')->label('دسته‌بندی‌ها')->state(fn (Order $record): string => self::couponLimit($snapshot($record), 'category'))->columnSpanFull(),
                TextEntry::make('coupon_brands')->label('برندها')->state(fn (Order $record): string => self::couponLimit($snapshot($record), 'brand'))->columnSpanFull(),
                TextEntry::make('coupon_products')->label('محصولات')->state(fn (Order $record): string => self::couponLimit($snapshot($record), 'product'))->columnSpanFull(),
            ]);
    }

    /**
     * The categories, brands or products a coupon was limited to, by the names kept on the order; «#۱۲» for an id
     * kept before names were (owner, 2026-12-18), «همه» when it had no limit.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private static function couponLimit(array $snapshot, string $kind): string
    {
        $ids = (array) ($snapshot[$kind.'_ids'] ?? []);
        $names = (array) ($snapshot[$kind.'_names'] ?? []);

        if ($ids === []) {
            return 'همه';
        }

        return implode('، ', array_map(fn (mixed $id): string => (string) ($names[$id] ?? '#'.PersianDigits::toPersian((int) $id)), $ids));
    }

    private static function money(string $column, string $label): TextEntry
    {
        return TextEntry::make($column)->label($label)->formatStateUsing(fn (int $state): string => Toman::format($state));
    }
}
