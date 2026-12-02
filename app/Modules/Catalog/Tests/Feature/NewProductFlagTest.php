<?php

declare(strict_types=1);

use App\Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use App\Modules\Catalog\Jobs\ClearNewProductFlags;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Support\ProductCardData;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;

use function Pest\Livewire\livewire;

/*
| The «جدید» badge (owner, 2026-12-02): an admin flag on the product instead of its age, turned off by itself at the
| midnight (Tehran) two weeks after it was turned on.
*/

function cardProduct(array $attributes = []): Product
{
    $product = Product::factory()->active()->create($attributes);
    ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_PRICE => 1_000_000]);

    return $product->fresh();
}

it('shows «جدید» only while the product is flagged, however recently it was added', function (): void {
    expect(ProductCardData::for(cardProduct())->badge)->toBeNull()
        ->and(ProductCardData::for(cardProduct([Product::COLUMN_NEW_SINCE => now()]))->badge)->toBe('جدید');
});

it('turns the flag on and off in the product form, keeping the day it was first turned on', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    $product = Product::factory()->withVariants()->create();

    livewire(EditProduct::class, ['record' => $product->getRouteKey()])->fillForm(['is_new' => true])->call('save')->assertHasNoFormErrors();
    $since = $product->fresh()->getNewSince();
    expect($since)->not->toBeNull();

    $this->travel(3)->days();
    livewire(EditProduct::class, ['record' => $product->getRouteKey()])->assertSchemaStateSet(['is_new' => true])->call('save')->assertHasNoFormErrors();
    expect($product->fresh()->getNewSince()?->equalTo($since))->toBeTrue();

    livewire(EditProduct::class, ['record' => $product->getRouteKey()])->fillForm(['is_new' => false])->call('save')->assertHasNoFormErrors();
    expect($product->fresh()->isMarkedNew())->toBeFalse();
});

it('turns flags off at the midnight two weeks after the day they were turned on', function (): void {
    $this->travelTo(Carbon::parse('2026-12-16 00:00:30', 'Asia/Tehran'));
    $flaggedTwoWeeksAgo = cardProduct([Product::COLUMN_NEW_SINCE => Carbon::parse('2026-12-02 23:50', 'Asia/Tehran')->utc()]);
    $flaggedThirteenDaysAgo = cardProduct([Product::COLUMN_NEW_SINCE => Carbon::parse('2026-12-03 00:10', 'Asia/Tehran')->utc()]);
    $notFlagged = cardProduct();

    (new ClearNewProductFlags)->handle(app(StoreSettings::class));

    expect($flaggedTwoWeeksAgo->fresh()->isMarkedNew())->toBeFalse()
        ->and($flaggedThirteenDaysAgo->fresh()->isMarkedNew())->toBeTrue()
        ->and($notFlagged->fresh()->isMarkedNew())->toBeFalse();
});

it('keeps the badge as many days as the store setting says', function (): void {
    app(SaveStoreSettings::class)([StoreSettings::NEW_BADGE_DAYS => 3]);
    $this->travelTo(Carbon::parse('2026-12-05 00:00:30', 'Asia/Tehran'));
    $threeDaysAgo = cardProduct([Product::COLUMN_NEW_SINCE => Carbon::parse('2026-12-02 12:00', 'Asia/Tehran')->utc()]);
    $twoDaysAgo = cardProduct([Product::COLUMN_NEW_SINCE => Carbon::parse('2026-12-03 12:00', 'Asia/Tehran')->utc()]);

    (new ClearNewProductFlags)->handle(app(StoreSettings::class));

    expect($threeDaysAgo->fresh()->isMarkedNew())->toBeFalse()->and($twoDaysAgo->fresh()->isMarkedNew())->toBeTrue();
});

it('runs the job every midnight, Tehran time', function (): void {
    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->description, ClearNewProductFlags::class));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 0 * * *')
        ->and($event->timezone)->toBe(config('app.display_timezone'));
});
