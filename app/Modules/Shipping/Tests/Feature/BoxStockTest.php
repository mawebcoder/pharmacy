<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Actions\ChangeOrderStatus;
use App\Modules\Orders\Enums\OrderActor;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shipping\Actions\CountShippingBoxStock;
use App\Modules\Shipping\Actions\PackOrder;
use App\Modules\Shipping\Actions\RecordShippingBoxPurchase;
use App\Modules\Shipping\Database\Seeders\TipaxCartonsSeeder;
use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages\EditShippingBox;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\Pages\ListShippingBoxes;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\RelationManagers\MovementsRelationManager;
use App\Modules\Shipping\Filament\Resources\ShippingBoxes\RelationManagers\PurchasesRelationManager;
use App\Modules\Shipping\Jobs\CheckShippingBoxStock;
use App\Modules\Shipping\Models\OrderParcel;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use App\Modules\Shipping\Queries\ActiveBoxes;
use App\Modules\Shipping\Queries\BoxStock;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Notifications\DatabaseNotification;

use function Pest\Livewire\livewire;

/*
| Box purchases and stock (owner, 2026-12-22): purchases add stock and set the box's price at checkout, packing takes
| boxes out, cancelling an unsent order brings them back, and an empty counted box is skipped.
*/

beforeEach(function (): void {
    $this->seed(TipaxCartonsSeeder::class);
});

function cartonOf(int $size): ShippingBox
{
    return ShippingBox::query()->where(ShippingBox::COLUMN_TIPAX_SIZE, $size)->sole();
}

/**
 * A paid order of one 120 g cream that fits Tipax cartons 1 (3 of it) and 2 (7 of it).
 */
function paidOrderForBoxes(int $quantity = 1): Order
{
    $order = Order::factory()->paid()->create();
    (new OrderItem)
        ->setOrderId($order->getId())
        ->setProductName('کرم')
        ->setSku('SKU-'.fake()->unique()->numerify('#####'))
        ->setQuantity($quantity)
        ->setProductSnapshot(['sku' => ['weight_g' => 120, 'box_capacities' => [cartonOf(1)->getId() => 3, cartonOf(2)->getId() => 7], 'is_liquid' => false, 'is_fragile' => false, 'ship_separately' => false]])
        ->setListPrice(500_000)
        ->setUnitPrice(500_000)
        ->setPaidUnit(500_000)
        ->setPaidTotal(500_000 * $quantity)
        ->save();

    return $order;
}

function stockOf(ShippingBox $box): ?int
{
    return app(BoxStock::class)->levels()[$box->getId()] ?? null;
}

it('adds a purchase to stock and prices the box from its latest purchase by date', function (): void {
    $box = cartonOf(1);

    $_ = app(RecordShippingBoxPurchase::class)($box->getId(), 100, 90_000, now()->subDays(3));
    $_ = app(RecordShippingBoxPurchase::class)($box->getId(), 50, 120_000, now());
    // Entered last but bought earlier: it does not change the price.
    $_ = app(RecordShippingBoxPurchase::class)($box->getId(), 20, 70_000, now()->subDays(5));

    expect(stockOf($box))->toBe(170)
        ->and(app(BoxStock::class)->latestPrices())->toBe([$box->getId() => 120_000])
        ->and(collect(app(ActiveBoxes::class)->specs())->firstWhere('id', $box->getId())?->latestPrice)->toBe(120_000);
});

it('takes the packed boxes out of stock, swaps them on repacking and changes nothing when run again', function (): void {
    $_ = app(CountShippingBoxStock::class)(cartonOf(1)->getId(), 10);
    $_ = app(CountShippingBoxStock::class)(cartonOf(2)->getId(), 10);
    $order = paidOrderForBoxes();

    app(PackOrder::class)($order->getId());

    expect([stockOf(cartonOf(1)), stockOf(cartonOf(2))])->toBe([9, 10]);

    // Five creams no longer fit carton 1: carton 1 comes back and carton 2 goes out.
    $order->items()->update([OrderItem::COLUMN_QUANTITY => 5]);
    app(PackOrder::class)($order->getId());
    app(PackOrder::class)($order->getId());

    expect([stockOf(cartonOf(1)), stockOf(cartonOf(2))])->toBe([10, 9])
        ->and(ShippingBoxMovement::query()->where(ShippingBoxMovement::COLUMN_ORDER_ID, $order->getId())->pluck(ShippingBoxMovement::COLUMN_REASON)->map->value->all())
        ->toBe([BoxMovementReason::Packed->value, BoxMovementReason::Unpacked->value, BoxMovementReason::Packed->value]); // carton 1 out, then back, then carton 2 out
});

it('does not count boxes before their first purchase or count', function (): void {
    app(PackOrder::class)(paidOrderForBoxes()->getId());

    expect(stockOf(cartonOf(1)))->toBeNull()
        ->and(ShippingBoxMovement::query()->count())->toBe(0);
});

it('skips a counted box with nothing in stock, so the packer takes the next size', function (): void {
    $_ = app(CountShippingBoxStock::class)(cartonOf(1)->getId(), 0);
    $order = paidOrderForBoxes();

    app(PackOrder::class)($order->getId());

    expect(OrderParcel::query()->sole()->getBoxId())->toBe(cartonOf(2)->getId());
});

it('lets an order being repacked keep the last box it already holds', function (): void {
    $_ = app(CountShippingBoxStock::class)(cartonOf(1)->getId(), 1);
    $order = paidOrderForBoxes();

    app(PackOrder::class)($order->getId());
    app(PackOrder::class)($order->getId());

    expect(OrderParcel::query()->sole()->getBoxId())->toBe(cartonOf(1)->getId())
        ->and(stockOf(cartonOf(1)))->toBe(0);
});

it('brings the boxes of a cancelled order back unless the parcel was sent', function (bool $sent, int $stock): void {
    $_ = app(CountShippingBoxStock::class)(cartonOf(1)->getId(), 10);
    $order = paidOrderForBoxes();
    app(PackOrder::class)($order->getId());

    if ($sent) {
        OrderParcel::query()->update([OrderParcel::COLUMN_TRACKING_CODE => '123456789']);
    }

    app(ChangeOrderStatus::class)($order, OrderStatus::Cancelled, OrderActor::Admin);

    expect(stockOf(cartonOf(1)))->toBe($stock);
})->with([
    'not sent' => [false, 10],
    'sent' => [true, 9],
]);

it('sets the stock to what was counted', function (): void {
    $box = cartonOf(1);
    $_ = app(RecordShippingBoxPurchase::class)($box->getId(), 30, 90_000, now());

    $movement = app(CountShippingBoxStock::class)($box->getId(), 25, 'شمارش انبار');

    expect(stockOf($box))->toBe(25)
        ->and($movement->getQuantity())->toBe(-5)
        ->and($movement->getReason())->toBe(BoxMovementReason::Count);
});

it('tells super admins each morning which active boxes are below the alert level', function (): void {
    $superAdmin = AdminUser::factory()->superAdmin()->create();
    app(SaveStoreSettings::class)([StoreSettings::SHIPPING_LOW_BOX_STOCK_BELOW => 20]);
    $_ = app(CountShippingBoxStock::class)(cartonOf(1)->getId(), 5);
    $_ = app(CountShippingBoxStock::class)(cartonOf(2)->getId(), 40);

    dispatch_sync(new CheckShippingBoxStock);

    $alert = DatabaseNotification::query()->sole();
    expect($alert->notifiable_id)->toBe($superAdmin->getKey())
        ->and($alert->data['title'])->toBe('موجودی کارتن کم است')
        ->and($alert->data['body'])->toContain('کارتن سایز 1: ۵ عدد')
        ->and($alert->data['body'])->not->toContain('کارتن سایز 2');
});

describe('the box pages', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    });

    it('records a purchase on the box page, in toman, and shows the new stock and price', function (): void {
        $box = cartonOf(3);

        livewire(PurchasesRelationManager::class, ['ownerRecord' => $box, 'pageClass' => EditShippingBox::class])
            ->callAction(TestAction::make('recordPurchase')->table(), [
                'quantity' => 40,
                'unit_price' => '12,000',
                'purchased_on' => now()->toDateString(),
                'supplier' => 'کارتن‌سازی نمونه',
            ])
            ->assertHasNoFormErrors()
            ->assertSee('کارتن‌سازی نمونه');

        expect(stockOf($box))->toBe(40)
            ->and(app(BoxStock::class)->latestPrices()[$box->getId()])->toBe(120_000);
        livewire(EditShippingBox::class, ['record' => $box->getId()])
            ->assertSee('موجودی: ۴۰ عدد')
            ->assertSee('آخرین قیمت خرید: ۱۲٬۰۰۰ تومان');
    });

    it('sets the counted stock from the box page', function (): void {
        $box = cartonOf(3);

        livewire(MovementsRelationManager::class, ['ownerRecord' => $box, 'pageClass' => EditShippingBox::class])
            ->callAction(TestAction::make('count')->table(), ['counted' => 15, 'note' => 'کارتن‌های قبلی'])
            ->assertHasNoFormErrors()
            ->assertSee('اصلاح موجودی');

        expect(stockOf($box))->toBe(15);
    });

    it('shows each box\'s stock in the list and warns below the alert level from the settings', function (): void {
        app(SaveStoreSettings::class)([StoreSettings::SHIPPING_LOW_BOX_STOCK_BELOW => 30]);
        $_ = app(CountShippingBoxStock::class)(cartonOf(1)->getId(), 12);
        $_ = app(CountShippingBoxStock::class)(cartonOf(2)->getId(), 50);

        livewire(ListShippingBoxes::class)
            ->assertSee('۱۲ عدد')
            ->assertSee('کمتر از ۳۰، کارتن بخرید')
            ->assertSee('۵۰ عدد')
            ->assertSee('شمارش نشده');
    });
});
