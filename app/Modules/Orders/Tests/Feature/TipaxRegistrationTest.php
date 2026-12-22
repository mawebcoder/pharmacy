<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\SourcingStatus;
use App\Modules\Orders\Events\OrderOnItsWay;
use App\Modules\Orders\Filament\Resources\Orders\Pages\ViewOrder;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Support\PrintFrame;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shipping\Enums\ParcelContent;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use App\Modules\Shipping\Enums\TipaxShipmentStatus;
use App\Modules\Shipping\Models\OrderParcel;
use App\Modules\Shipping\Models\TipaxShipment;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

/*
| «تحویل به حمل» with the tracking codes typed from Tipax's panel (owner, 2026-12-22) and Tipax's callbacks (roadmap
| S35); returns are in OrderReturnTest. Answers shaped as Tipax's OmV4OrderListDto.
*/

beforeEach(function (): void {
    config([
        'shipping.tipax.base_url' => 'https://tipax.test',
        'shipping.tipax.username' => 'shop',
        'shipping.tipax.password' => 'test-password',
        'shipping.tipax.api_key' => 'test-api-key',
        'shipping.tipax.webhook_secret' => 'hook-secret',
    ]);
    Cache::flush();
    app(SaveStoreSettings::class)([
        StoreSettings::SHIPPING_ORIGIN_CITY_ID => 1199,
        StoreSettings::SHIPPING_SENDER_NAME => 'انبار هوتانا',
        StoreSettings::SHIPPING_SENDER_MOBILE => '09121112233',
        StoreSettings::SHIPPING_SENDER_ADDRESS => 'کرج، خیابان بهار، پلاک ۱۰',
    ]);
    $this->refuse = false;
    $this->nextCode = 'TIPAX-0001';
    $this->extraCodes = [];
    Http::fake(fn (Request $request) => match (true) {
        str_ends_with($request->url(), 'Account/token') => Http::response(['accessToken' => 'token-123', 'expiresIn' => 3600]),
        $this->refuse => Http::response(['isSuccess' => false, 'statusCode' => 'ServiceNotAvailable', 'message' => 'سرویس در این مسیر فعال نیست'], 400),
        default => Http::response(['trackingCodesWithTitles' => array_map(
            fn (string $code): array => ['trackingCode' => $code, 'customTitle' => 'x'],
            [$this->nextCode, ...$this->extraCodes],
        ), 'correlationId' => 'corr-123']),
    });
    $this->order = Order::factory()->paid()->create([
        Order::COLUMN_NUMBER => 'HUT-140508-000200',
        Order::COLUMN_STATUS => OrderStatus::Processing,
        Order::COLUMN_SOURCING_STATUS => SourcingStatus::ReadyToPack,
        Order::COLUMN_ADDRESS_SNAPSHOT => ['title' => 'خانه', 'city_id' => 1101, 'province' => 'اصفهان', 'city' => 'اصفهان', 'main_street' => 'چهارباغ', 'plaque' => '12', 'postal_code' => '8143913111', 'receiver_name' => 'سارا رضایی', 'receiver_mobile' => '09123456789'],
        Order::COLUMN_SHIPPING_QUOTE_SNAPSHOT => ['label' => 'تیپاکس اکسپرس', 'method' => 'tipax', 'details' => ['service_id' => 1]],
    ]);
    (new OrderParcel)->setOrderId($this->order->getId())->setSequence(1)->setBoxId(3)
        ->setBoxSnapshot(['name' => 'کارتن سایز 3', 'length_cm' => 20, 'width_cm' => 20, 'height_cm' => 15, 'empty_weight_g' => 150, 'tipax_size' => 3])
        ->setItems([])->setItemsWeightG(1200)->setTotalWeightG(1350)->setDeclaredValue(2_000_000)
        ->setContentType(ParcelContent::General)->setTipaxContentId(37)->setIsEstimate(false)->save();
});

function registered(string $kind = 'outbound'): ?TipaxShipment
{
    return TipaxShipment::query()->where(TipaxShipment::COLUMN_KIND, $kind)->first();
}

it('sends the order on its way at «تحویل به حمل» with each box\'s code typed from Tipax\'s panel, without asking Tipax', function (): void {
    Event::fake([OrderOnItsWay::class]);
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $this->actingAs(AdminUser::factory()->create()->assignRole(AdminRole::SuperAdmin->value), 'admin');
    (new OrderParcel)->setOrderId($this->order->getId())->setSequence(2)->setBoxId(1)
        ->setBoxSnapshot(['name' => 'کارتن سایز 1', 'length_cm' => 15, 'width_cm' => 10, 'height_cm' => 10, 'empty_weight_g' => 60, 'tipax_size' => 1])
        ->setItems([])->setItemsWeightG(300)->setTotalWeightG(360)->setDeclaredValue(500_000)
        ->setContentType(ParcelContent::General)->setIsEstimate(false)->save();

    livewire(ViewOrder::class, ['record' => $this->order->getRouteKey()])
        ->callAction('sendOnItsWay', ['tracking_codes' => [1 => 'TPX-A1', 2 => '']])
        ->assertHasActionErrors(['tracking_codes.2' => 'required']);
    expect($this->order->refresh()->getStatus())->toBe(OrderStatus::Processing);

    livewire(ViewOrder::class, ['record' => $this->order->getRouteKey()])
        ->callAction('sendOnItsWay', ['tracking_codes' => [1 => ' TPX-A1 ', 2 => 'TPX-B2']])
        ->assertHasNoActionErrors();

    // Kept as the order's Tipax shipment, so the dashboard follows it like before.
    expect($this->order->refresh())->getStatus()->toBe(OrderStatus::OnTheWay)->getTrackingCode()->toBe('TPX-A1')
        ->and(OrderParcel::query()->orderBy(OrderParcel::COLUMN_SEQUENCE)->pluck(OrderParcel::COLUMN_TRACKING_CODE)->all())->toBe(['TPX-A1', 'TPX-B2'])
        ->and(registered())->getStatus()->toBe(TipaxShipmentStatus::Registered)->getTraceCode()->toBe('HUT-140508-000200')->getTrackingCodes()->toBe(['TPX-A1', 'TPX-B2']);
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'OmOrder'));
    Event::assertDispatched(OrderOnItsWay::class);
});

it('keeps Tipax\'s callback on the shipment, only with our secret', function (): void {
    (new TipaxShipment)->setOrderId($this->order->getId())->setKind(TipaxShipmentKind::Outbound)->setTraceCode($this->order->getNumber())
        ->setStatus(TipaxShipmentStatus::Registered)->setCorrelationId('corr-123')->setTrackingCodes(['TIPAX-0001'])->save();

    $this->postJson('/webhooks/tipax/order/failure?secret=wrong', ['correlationId' => 'corr-123'])->assertForbidden();
    $this->postJson('/webhooks/tipax/order/failure?secret=hook-secret', ['correlationId' => 'corr-123', 'message' => 'آدرس نامعتبر'])->assertOk();

    expect(registered())->getStatus()->toBe(TipaxShipmentStatus::Failed)->getFailureReason()->toBe('آدرس نامعتبر');
});

it('prints the invoice in place for the admin', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::Operator)->create(), 'admin');

    livewire(ViewOrder::class, ['record' => $this->order->getRouteKey()])
        ->assertActionVisible('printInvoice')
        ->assertSeeHtml('"'.PrintFrame::script(route('orders.invoice.print', $this->order->getId())).'"');
    $this->get(route('orders.invoice.print', $this->order->getId()))->assertOk()->assertSee('HUT-140508-000200');
});
