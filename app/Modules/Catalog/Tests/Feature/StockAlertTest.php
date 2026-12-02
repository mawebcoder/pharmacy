<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\ApplyVariantPrices;
use App\Modules\Catalog\Actions\SetStockHold;
use App\Modules\Catalog\Data\VariantPriceUpdate;
use App\Modules\Catalog\Enums\PricingInputChange;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Events\PricingInputsChanged;
use App\Modules\Catalog\Jobs\NotifyStockAlerts;
use App\Modules\Catalog\Livewire\StockAlertToggle;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\StockAlert;
use App\Modules\Catalog\Support\ProductCardData;
use App\Modules\Identity\Actions\NotifyCustomer;
use App\Modules\Identity\Models\Customer;
use App\Modules\Identity\Queries\CustomerContact;
use App\Modules\Notifications\Enums\SmsTemplate;
use App\Modules\Notifications\Jobs\SendSmsJob;
use App\Modules\Pricing\Models\VariantPrice;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

use function Pest\Livewire\livewire;

/*
| «خبرم کن» (owner, 2026-12-02): a signed-in customer waits for an out-of-stock product and is texted when it is back in
| stock (the wait ends) or discounted (once), while «پیامک «خبرم کن»» is on.
*/

beforeEach(function (): void {
    Queue::fake([SendSmsJob::class]);
    $this->customer = Customer::factory()->named()->create([Customer::COLUMN_MOBILE => '09121112233']);
    $this->product = Product::factory()->active()->create([Product::COLUMN_NAME_FA => 'کرم اوره']);
    $this->variant = ProductVariant::factory()->for($this->product)->create([
        ProductVariant::COLUMN_OFFICIAL_PRICE => null,
        ProductVariant::COLUMN_PRICE => 1_000_000,
        ProductVariant::COLUMN_SALE_PRICE => null,
        ProductVariant::COLUMN_STOCK_STATUS => StockStatus::OutOfStock,
    ]);
});

function waitFor(Customer $customer, Product $product): void
{
    test()->actingAs($customer, 'customer');
    livewire(StockAlertToggle::class)->dispatch('stock-alert-toggle', productId: $product->getId())->assertDispatched('stock-alert-updated', productId: $product->getId(), waiting: true);
}

it('shows «خبرم کن» on an out-of-stock card instead of the cart row, and the discount note on the product page', function (): void {
    $card = Blade::render('<x-catalog::product-card :product="$product" />', ['product' => $this->product->fresh(['variants', 'media', 'brand'])]);

    expect(ProductCardData::for($this->product->fresh())->inStock)->toBeFalse()
        ->and($card)->toContain('stock-alert-toggle')->toContain('خبرم کن');
    $this->get(route('products.show', $this->product))->assertOk()->assertSee(['خبرم کن', StockAlertToggle::WAITING_NOTE]);
});

it('asks a guest to sign in, and toggles the wait for a signed-in customer', function (): void {
    livewire(StockAlertToggle::class)->dispatch('stock-alert-toggle', productId: $this->product->getId())->assertNotDispatched('stock-alert-updated');
    expect(StockAlert::query()->count())->toBe(0);

    waitFor($this->customer, $this->product);
    expect(StockAlert::query()->sole()->getCustomerId())->toBe($this->customer->getId());

    livewire(StockAlertToggle::class)->dispatch('stock-alert-toggle', productId: $this->product->getId())->assertDispatched('stock-alert-updated', waiting: false);
    expect(StockAlert::query()->count())->toBe(0);
});

it('texts the waiting customer once the product is back in stock, and ends the wait', function (): void {
    waitFor($this->customer, $this->product);

    $this->variant->setStockStatus(StockStatus::Available)->save();

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::StockBackInStock
        && $job->message->mobile === '09121112233'
        && $job->message->args === ['سارا رضایی', 'کرم اوره']);
    expect(StockAlert::query()->count())->toBe(0)
        ->and($this->customer->notifications()->count())->toBe(1);
});

it('texts a discount once while the customer keeps waiting for stock', function (): void {
    waitFor($this->customer, $this->product);

    $this->variant->setSalePrice(800_000)->save();
    $this->variant->setSalePrice(700_000)->save();

    Queue::assertPushed(SendSmsJob::class, 1);
    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->template === SmsTemplate::StockDiscount && $job->message->args[2] === '20');
    expect(StockAlert::query()->sole()->getDiscountNotifiedAt())->not->toBeNull();
});

it('keeps the waits but texts nobody while «پیامک «خبرم کن»» is off', function (): void {
    app(SaveStoreSettings::class)([StoreSettings::STOCK_ALERT_SMS => false]);
    waitFor($this->customer, $this->product);

    $this->variant->setStockStatus(StockStatus::Available)->save();

    Queue::assertNotPushed(SendSmsJob::class);
    expect(StockAlert::query()->count())->toBe(1);
});

it('reads the same number of times however many customers wait (no query per customer)', function (): void {
    $selectsFor = function (int $waiting): int {
        StockAlert::query()->delete();
        $this->variant->setStockStatus(StockStatus::OutOfStock)->saveQuietly();
        foreach (Customer::factory()->count($waiting)->create() as $customer) {
            StockAlert::query()->insert([StockAlert::COLUMN_CUSTOMER_ID => $customer->getId(), StockAlert::COLUMN_PRODUCT_ID => $this->product->getId(), StockAlert::COLUMN_CREATED_AT => now()]);
        }
        $this->variant->setStockStatus(StockStatus::Available)->saveQuietly();

        DB::flushQueryLog();
        DB::enableQueryLog();
        (new NotifyStockAlerts($this->product->getId(), backInStock: true))->handle(app(StoreSettings::class), app(CustomerContact::class), app(NotifyCustomer::class));
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn (array $query): bool => str_starts_with(strtolower($query['query']), 'select'))->count();
    };

    $selectsFor(1);

    expect($selectsFor(6))->toBe($selectsFor(2));
});

it('hides «خبرم کن» while the admin turns the button off', function (): void {
    app(SaveStoreSettings::class)([StoreSettings::STOCK_ALERT_BUTTON => false]);

    $card = Blade::render('<x-catalog::product-card :product="$product" />', ['product' => $this->product->fresh(['variants', 'media', 'brand'])]);

    expect($card)->not->toContain('stock-alert-toggle');
    $this->get(route('products.show', $this->product))->assertOk()->assertDontSee(StockAlertToggle::WAITING_NOTE);
});

it('keeps a held SKU out of stock whatever its suppliers say, until released', function (): void {
    Event::fake([PricingInputsChanged::class]);
    $this->variant->setStockStatus(StockStatus::Available)->save();
    $record = VariantPrice::factory()->create([VariantPrice::COLUMN_VARIANT_ID => $this->variant->getId()])->getId();

    app(SetStockHold::class)([$this->variant->getId()], true);
    expect($this->variant->fresh())->isHeldOutOfStock()->toBeTrue()->getStockStatus()->toBe(StockStatus::OutOfStock);

    app(ApplyVariantPrices::class)([new VariantPriceUpdate($this->variant->getId(), 1_000_000, null, $record, StockStatus::Available)]);
    expect($this->variant->fresh()->getStockStatus())->toBe(StockStatus::OutOfStock);

    app(SetStockHold::class)([$this->variant->getId()], false);
    expect($this->variant->fresh()->isHeldOutOfStock())->toBeFalse();
    Event::assertDispatched(PricingInputsChanged::class, fn (PricingInputsChanged $event): bool => $event->variantIds === [$this->variant->getId()] && $event->change === PricingInputChange::StockReleased);

    app(ApplyVariantPrices::class)([new VariantPriceUpdate($this->variant->getId(), 1_000_000, null, $record, StockStatus::Available)]);
    expect($this->variant->fresh()->getStockStatus())->toBe(StockStatus::Available);
});
