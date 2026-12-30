<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\AddProductsToCollection;
use App\Modules\Catalog\Database\Seeders\PopularCollectionSeeder;
use App\Modules\Catalog\Enums\CollectionKind;
use App\Modules\Catalog\Filament\Resources\Collections\Pages\CreateCollection;
use App\Modules\Catalog\Filament\Resources\Collections\Pages\EditCollection;
use App\Modules\Catalog\Filament\Resources\Collections\Pages\ListCollections;
use App\Modules\Catalog\Filament\Resources\Collections\RelationManagers\CollectionProductsRelationManager;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Queries\AdminOptions;
use App\Modules\Content\Enums\HomeWidgetType;
use App\Modules\Content\Models\HomeWidget;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    // Starting data the migrations no longer insert (owner, 2026-11-17).
    $this->seed(PopularCollectionSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
});

describe('as a content editor', function (): void {
    beforeEach(function (): void {
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin');
    });

    it('adds the products of the picked SKUs once each', function (): void {
        $collection = ProductCollection::factory()->create();
        $product = Product::factory()->create();
        [$small, $large] = ProductVariant::factory()->for($product)->count(2)->create();

        livewire(CollectionProductsRelationManager::class, ['ownerRecord' => $collection, 'pageClass' => EditCollection::class])
            ->callAction(TestAction::make('addProducts')->table(), ['sku_ids' => [$small->getId(), $large->getId()]])
            ->assertHasNoFormErrors();

        expect($collection->products()->pluck('products.id')->all())->toBe([$product->getId()]);
    });

    it('saves a temporary collection with its redirect path', function (): void {
        livewire(CreateCollection::class)
            ->fillForm([
                ProductCollection::COLUMN_NAME_FA => 'انتخاب‌های هفته',
                ProductCollection::COLUMN_KIND => CollectionKind::Temporary->value,
                ProductCollection::COLUMN_REDIRECT_TO => '/categories/skin-care',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $collection = ProductCollection::query()->where(ProductCollection::COLUMN_NAME_FA, 'انتخاب‌های هفته')->sole();
        expect($collection->getKind())->toBe(CollectionKind::Temporary)
            ->and($collection->getSlug())->toStartWith('promo-')
            ->and($collection->getRedirectTo())->toBe('/categories/skin-care');
    });

    it('refuses a slug that does not fit the collection\'s kind', function (CollectionKind $kind, string $slug): void {
        livewire(CreateCollection::class)
            ->fillForm([
                ProductCollection::COLUMN_NAME_FA => 'کالکشن',
                ProductCollection::COLUMN_KIND => $kind->value,
                ProductCollection::COLUMN_SLUG => $slug,
            ])
            ->call('create')
            ->assertHasFormErrors([ProductCollection::COLUMN_SLUG]);
    })->with([
        'temporary without promo-' => [CollectionKind::Temporary, 'nowruz-sale'],
        'evergreen with promo-' => [CollectionKind::Evergreen, 'promo-skin-care'],
        'seasonal with a Jalali year' => [CollectionKind::Seasonal, 'nowruz-gifts-1406'],
        'evergreen with a Gregorian year' => [CollectionKind::Evergreen, 'sunscreen-2027'],
    ]);

    it('accepts a slug that fits the collection\'s kind', function (CollectionKind $kind, string $slug): void {
        livewire(CreateCollection::class)
            ->fillForm([
                ProductCollection::COLUMN_NAME_FA => 'کالکشن',
                ProductCollection::COLUMN_KIND => $kind->value,
                ProductCollection::COLUMN_SLUG => $slug,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(ProductCollection::query()->where(ProductCollection::COLUMN_SLUG, $slug)->exists())->toBeTrue();
    })->with([
        'temporary' => [CollectionKind::Temporary, 'promo-nowruz-1406'],
        'seasonal' => [CollectionKind::Seasonal, 'nowruz-gifts'],
        'evergreen with a number that is not a year' => [CollectionKind::Evergreen, 'sunscreen-spf50'],
    ]);

    it('gives an evergreen collection no end date', function (): void {
        $collection = ProductCollection::factory()->seasonal()->create([ProductCollection::COLUMN_ENDS_AT => now()->addMonth()]);

        livewire(EditCollection::class, ['record' => $collection->getRouteKey()])
            ->assertFormFieldVisible(ProductCollection::COLUMN_ENDS_AT)
            ->fillForm([ProductCollection::COLUMN_KIND => CollectionKind::Evergreen->value])
            ->assertFormFieldHidden(ProductCollection::COLUMN_ENDS_AT)
            ->call('save')
            ->assertHasNoFormErrors();

        expect($collection->fresh()->getKind())->toBe(CollectionKind::Evergreen)
            ->and($collection->fresh()->getEndsAt())->toBeNull();
    });

    it('accepts only a path on this site as the redirect', function (string $redirect): void {
        livewire(CreateCollection::class)
            ->fillForm([
                ProductCollection::COLUMN_NAME_FA => 'کمپین',
                ProductCollection::COLUMN_KIND => CollectionKind::Temporary->value,
                ProductCollection::COLUMN_REDIRECT_TO => $redirect,
            ])
            ->call('create')
            ->assertHasFormErrors([ProductCollection::COLUMN_REDIRECT_TO => 'regex']);
    })->with(['another site' => 'https://example.com/x', 'protocol-relative' => '//example.com', 'no leading slash' => 'categories/skin-care', 'with a space' => '/a b']);

    it('saves an evergreen collection marked «don\'t index» and keeps no redirect path', function (): void {
        livewire(CreateCollection::class)
            ->fillForm([
                ProductCollection::COLUMN_NAME_FA => 'شامپوها',
                ProductCollection::COLUMN_KIND => CollectionKind::Evergreen->value,
                ProductCollection::COLUMN_NOINDEX => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $collection = ProductCollection::query()->where(ProductCollection::COLUMN_NAME_FA, 'شامپوها')->sole();
        expect($collection->getKind())->toBe(CollectionKind::Evergreen)
            ->and($collection->isNoindex())->toBeTrue()
            ->and($collection->getRedirectTo())->toBeNull();
    });

    it('tells whether the home page shows each collection\'s rail', function (): void {
        $shown = ProductCollection::factory()->create();
        $product = Product::factory()->active()->create();
        ProductVariant::factory()->for($product)->create();
        app(AddProductsToCollection::class)($shown, [$product->getId()]);
        $empty = ProductCollection::factory()->create();
        $paused = ProductCollection::factory()->create();
        $none = ProductCollection::factory()->create();
        HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => $shown->getId()])->create([HomeWidget::COLUMN_IS_ACTIVE => false]);
        HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => $shown->getId()])->create();
        HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => $empty->getId()])->create();
        HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => $paused->getId()])->create([HomeWidget::COLUMN_IS_ACTIVE => false]);

        livewire(ListCollections::class)
            ->assertTableColumnStateSet('home_page', 'نمایش داده می‌شود', $shown)
            ->assertTableColumnStateSet('home_page', 'کالکشن محصول موجودی ندارد', $empty)
            ->assertTableColumnStateSet('home_page', 'غیرفعال', $paused)
            ->assertTableColumnStateSet('home_page', null, $none);
    });

    it('cannot delete «محصولات محبوب»', function (): void {
        $popular = ProductCollection::query()->where(ProductCollection::COLUMN_SLUG, ProductCollection::POPULAR_SLUG)->sole();

        livewire(EditCollection::class, ['record' => $popular->getRouteKey()])->assertActionHidden(DeleteAction::class);
    });
});

it('finds SKUs by product name and SKU code', function (string $term): void {
    $product = Product::factory()->create([Product::COLUMN_NAME_FA => 'کرم مرطوب‌کننده اوره']);
    $sku = ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_SKU => 'EUC-000101-01']);
    ProductVariant::factory()->create();

    expect(array_keys(app(AdminOptions::class)->search('sku', $term)))->toBe([$sku->getId()]);
})->with(['product name' => 'مرطوب', 'SKU code' => 'EUC-0001']);

it('finds a SKU by its id and by its product id', function (): void {
    $sku = ProductVariant::factory()->create();

    expect(app(AdminOptions::class)->search('sku', (string) $sku->getId()))->toHaveKey($sku->getId())
        ->and(app(AdminOptions::class)->search('sku', (string) $sku->getProductId()))->toHaveKey($sku->getId());
});
