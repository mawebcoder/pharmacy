<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\Actions\RecordTipaxShipment;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use App\Modules\Shipping\Enums\TipaxShipmentStatus;
use App\Modules\Shipping\Filament\Pages\TipaxPage;
use App\Modules\Shipping\Filament\Widgets\TipaxMismatchesWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxParcelsWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxStatsWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxTicketsWidget;
use App\Modules\Shipping\Filament\Widgets\TipaxTransactionsWidget;
use App\Modules\Shipping\Jobs\CheckTipaxWallet;
use App\Modules\Shipping\Models\TipaxShipment;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

/*
| «تیپاکس» in «ارسال» (owner, 2026-12-12; moved off the dashboard 2026-12-13): the boxes still out with their orders and Tipax status, stuck
| parcels, the wallet (alerted below the threshold), costs against what customers paid, tickets and mismatches.
*/

beforeEach(function (): void {
    config([
        'shipping.tipax.base_url' => 'https://tipax.test',
        'shipping.tipax.username' => 'shop',
        'shipping.tipax.password' => 'test-password',
        'shipping.tipax.api_key' => 'test-api-key',
        'shipping.tipax.retries' => 0,
        'shipping.tipax.pricing.price_unit' => 'rial',
        'shipping.tipax.dashboard.low_wallet_below' => 5_000_000,
        'shipping.tipax.dashboard.wallet_charge_url' => 'https://tipax-panel.test/wallet',
        'shipping.tipax.dashboard.stuck_pickup_days' => 2,
        'shipping.tipax.dashboard.stuck_transit_days' => 7,
    ]);
    Cache::flush();
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);

    $this->tipaxDown = false;
    $this->wallet = 3_000_000;
    Http::fake(fn (Request $request) => match (true) {
        str_ends_with($request->url(), 'Account/token') => Http::response(['accessToken' => 'token-123', 'expiresIn' => 3600]),
        $this->tipaxDown => Http::response('error', 500),
        str_contains($request->url(), 'Tracking/ByTrackingCode') => Http::response(['data' => [
            ['trackingCode' => 'TPX-ON-WAY', 'statusId' => 62, 'status' => 'در مسیر مبدا'],
            ['trackingCode' => 'TPX-DONE', 'statusId' => 50, 'status' => 'تحویل به گیرنده'],
        ]]),
        str_contains($request->url(), 'Tracking/BriefTracking') => Http::response([
            'contractStatusName' => 'در حال توزیع', 'receiverCityName' => 'اصفهان', 'assignedAgencyName' => 'نمایندگی اصفهان مرکزی', 'terminateTime' => null,
        ]),
        str_contains($request->url(), 'Customers/Wallet') => Http::response((string) $this->wallet),
        str_contains($request->url(), 'Customers/Remain') => Http::response('-1200000'),
        str_ends_with($request->url(), 'api/OM/v4/Customers') => Http::response(['customerId' => 77, 'fullName' => 'هوتانا']),
        str_contains($request->url(), 'Financial/GetDocuments') => Http::response([
            ['id' => 9, 'debt' => 850_000, 'credit' => 0, 'description' => 'هزینه ارسال PH-1001', 'insertDate' => '2026-12-10T08:00:00'],
        ]),
        str_contains($request->url(), 'GetSumTotalAmountByTrackingCodes') => Http::response('"95000"'),
        str_contains($request->url(), 'GetPriceDetailByTrackingCode') => Http::response(['shippingCost' => 700_000, 'tax' => 63_000, 'finalAmount' => 763_000]),
        str_contains($request->url(), 'Ticketing') => Http::response(['totalCount' => 1, 'result' => [
            ['id' => 31, 'subject' => 'تأخیر در جمع‌آوری', 'department' => 'پشتیبانی', 'priority' => 'بالا', 'statusName' => 'در حال بررسی', 'createdOnJalali' => '1405/09/20'],
        ]]),
        str_contains($request->url(), 'GetReadyForPickupList') => Http::response(['isSuccess' => true, 'data' => [['id' => 1], ['id' => 2]]]),
        str_contains($request->url(), 'OmGetFullList') => Http::response([
            ['traceCode' => 'PH-1001', 'orderStatus' => 'ثبت شده', 'isActive' => true],
            ['traceCode' => 'PH-9999', 'orderStatus' => 'ثبت شده', 'isActive' => true],
        ]),
        default => Http::response('not faked', 404),
    });

    $this->onTheWay = tipaxOrder('PH-1001', 'TPX-ON-WAY', OrderStatus::OnTheWay, registeredDaysAgo: 8, shippingTotal: 900_000);
    $this->delivered = tipaxOrder('PH-1002', 'TPX-DONE', OrderStatus::OnTheWay, registeredDaysAgo: 3, shippingTotal: 800_000);
});

function tipaxOrder(string $number, string $trackingCode, OrderStatus $status, int $registeredDaysAgo, int $shippingTotal): Order
{
    $order = Order::factory()->paid()->create([
        Order::COLUMN_NUMBER => $number,
        Order::COLUMN_STATUS => $status,
        Order::COLUMN_SHIPPING_TOTAL => $shippingTotal,
    ]);
    (new TipaxShipment)
        ->setOrderId($order->getId())
        ->setKind(TipaxShipmentKind::Outbound)
        ->setStatus(TipaxShipmentStatus::Registered)
        ->setTraceCode($number)
        ->setTrackingCodes([$trackingCode])
        ->setRequest(['traceCode' => $number])
        ->setRegisteredAt(now()->subDays($registeredDaysAgo))
        ->save();

    return $order;
}

function actingAsOrderStaff(): void
{
    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::Operator)->create(), 'admin');
}

function actingAsTipaxSuperAdmin(): void
{
    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
}

function tipaxCalls(string $path): int
{
    return count(Http::recorded(fn (Request $request): bool => str_contains($request->url(), $path)));
}

it('lists the boxes still out with their order, tracking code and Tipax status, marks stuck ones, and asks Tipax once', function (): void {
    actingAsOrderStaff();

    livewire(TipaxParcelsWidget::class)
        ->assertSee('PH-1001')
        ->assertSee('TPX-ON-WAY')
        ->assertSee('در مسیر مبدا')
        ->assertSee('جمع‌آوری شد')
        ->assertSee('گیرکرده')
        ->assertDontSee('PH-1002');
    livewire(TipaxStatsWidget::class)->assertSee('در راه')->assertSee('آماده جمع‌آوری تیپاکس')->assertDontSee('کیف پول تیپاکس');

    expect(tipaxCalls('Tracking/ByTrackingCode'))->toBe(1);
    // Tipax's pickup list takes the bare customer id as its JSON body.
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'GetReadyForPickupList') && $request->body() === '77');
});

it('leaves delivered and cancelled orders out without asking Tipax about them', function (): void {
    actingAsOrderStaff();
    $this->onTheWay->setAttribute(Order::COLUMN_STATUS, OrderStatus::Delivered)->save();
    $this->delivered->setAttribute(Order::COLUMN_STATUS, OrderStatus::Cancelled)->save();

    livewire(TipaxParcelsWidget::class)->assertSee('مرسوله‌ای در راه نیست');

    expect(tipaxCalls('Tracking/ByTrackingCode'))->toBe(0);
});

it('says the status is unknown when Tipax does not answer', function (): void {
    actingAsOrderStaff();
    $this->tipaxDown = true;

    livewire(TipaxParcelsWidget::class)->assertSee('PH-1001')->assertSee('PH-1002')->assertSee('تیپاکس پاسخ نداد');
});

it('shows super admins the wallet, red below the threshold and linked to the charge page, and what boxes out cost against what customers paid', function (): void {
    actingAsTipaxSuperAdmin();

    livewire(TipaxStatsWidget::class)
        ->assertSee('کیف پول تیپاکس')
        ->assertSee('۳۰۰٬۰۰۰ تومان')
        ->assertSee('کیف پول را شارژ کنید')
        ->assertSeeHtml('href="https://tipax-panel.test/wallet"')
        ->assertSee('۹۵٬۰۰۰ تومان')
        ->assertSee('از مشتری گرفته شده: ۹۰٬۰۰۰ تومان');
    livewire(TipaxTransactionsWidget::class)->assertSee('هزینه ارسال PH-1001')->assertSee('۸۵٬۰۰۰ تومان');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'GetSumTotalAmountByTrackingCodes') && $request->data() === ['TPX-ON-WAY']);
});

it('is a page in «ارسال» for staff who see orders, not on the dashboard', function (): void {
    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->create(), 'admin');
    expect(TipaxPage::canAccess())->toBeFalse();

    actingAsOrderStaff();
    expect(TipaxPage::canAccess())->toBeTrue()
        ->and(TipaxPage::getNavigationGroup())->toBe('ارسال');
    livewire(TipaxPage::class)->assertOk()->assertSee('تیپاکس');

    foreach ([TipaxStatsWidget::class, TipaxParcelsWidget::class, TipaxTicketsWidget::class, TipaxMismatchesWidget::class, TipaxTransactionsWidget::class] as $widget) {
        expect($widget::isDiscovered())->toBeFalse();
    }
});

it('asks Tipax for a box with «استعلام» and shows the answer in the row\'s «نتیجه استعلام» column', function (): void {
    actingAsOrderStaff();
    $this->onTheWay->setTrackingCode('TPX-ON-WAY')->save();
    Cache::flush();
    $shipmentId = TipaxShipment::query()->where(TipaxShipment::COLUMN_ORDER_ID, $this->onTheWay->getId())->value('id');

    livewire(TipaxParcelsWidget::class)
        ->assertSee('نتیجه استعلام')
        ->assertSee('هنوز استعلام نشده')
        ->assertDontSee('در حال توزیع')
        ->callTableAction('inquire', $shipmentId)
        ->assertNotified('وضعیت مرسوله: در حال توزیع')
        ->assertSee('در حال توزیع')
        ->assertSee('مقصد: اصفهان')
        ->assertSee('نمایندگی اصفهان مرکزی');

    expect(tipaxCalls('Tracking/BriefTracking/TPX-ON-WAY'))->toBe(1);
});

it('hides the wallet, transactions and costs from staff other than super admins', function (): void {
    actingAsOrderStaff();

    expect(TipaxTransactionsWidget::canView())->toBeFalse();
    livewire(TipaxParcelsWidget::class)->assertTableActionHidden('priceDetail', TipaxShipment::query()->value('id'));
});

it('shows a parcel\'s cost lines at Tipax to super admins', function (): void {
    actingAsTipaxSuperAdmin();
    $shipmentId = TipaxShipment::query()->where(TipaxShipment::COLUMN_TRACE_CODE, 'PH-1001')->value('id');

    livewire(TipaxParcelsWidget::class)
        ->mountTableAction('priceDetail', $shipmentId)
        ->assertMountedActionModalSee(['TPX-ON-WAY', 'هزینه حمل', 'مالیات', '۷۶٬۳۰۰ تومان']);
});

it('lists Tipax\'s support tickets and the orders that are on one side only', function (): void {
    actingAsOrderStaff();
    // Typed from Tipax's panel (owner, 2026-12-22): not under our trace code at Tipax, so never «site only».
    app(RecordTipaxShipment::class)(Order::factory()->paid()->create()->getId(), TipaxShipmentKind::Outbound, 'PH-1003', ['TPX-TYPED']);
    $this->travel(3)->hours();

    livewire(TipaxTicketsWidget::class)->assertSee('تأخیر در جمع‌آوری')->assertSee('در حال بررسی');
    livewire(TipaxMismatchesWidget::class)
        ->assertSee('PH-9999')
        ->assertSee('در تیپاکس هست، در سایت ثبت نشده')
        ->assertSee('PH-1002')
        ->assertSee('در سایت ثبت شده، در تیپاکس پیدا نشد')
        ->assertDontSee('PH-1001')
        ->assertDontSee('PH-1003');
});

it('alerts super admins each morning when the Tipax wallet is low, with the charge link, and not when it is enough', function (): void {
    $superAdmin = AdminUser::factory()->superAdmin()->create();

    dispatch_sync(new CheckTipaxWallet);

    $alert = DatabaseNotification::query()->sole();
    expect($alert->notifiable_id)->toBe($superAdmin->getKey())
        ->and($alert->data['title'])->toBe('موجودی کیف پول تیپاکس کم است')
        ->and($alert->data['body'])->toContain('۳۰۰٬۰۰۰ تومان')
        ->and($alert->data['actions'][0])->toMatchArray(['label' => 'شارژ کیف پول', 'url' => 'https://tipax-panel.test/wallet']);

    DatabaseNotification::query()->delete();
    $this->wallet = 9_000_000;
    dispatch_sync(new CheckTipaxWallet);

    expect(DatabaseNotification::query()->count())->toBe(0);
});
