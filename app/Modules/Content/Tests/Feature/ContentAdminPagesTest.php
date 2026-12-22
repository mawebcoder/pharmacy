<?php

declare(strict_types=1);

use App\Modules\Catalog\Filament\Resources\Collections\Pages\ListCollections;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Content\Actions\SetPlaceBanners;
use App\Modules\Content\Enums\BannerPlace;
use App\Modules\Content\Enums\HomeWidgetType;
use App\Modules\Content\Enums\LinkType;
use App\Modules\Content\Filament\Resources\Banners\Pages\CreateBanner;
use App\Modules\Content\Filament\Resources\Banners\Pages\EditBanner;
use App\Modules\Content\Filament\Resources\Banners\Pages\ListBanners;
use App\Modules\Content\Filament\Resources\HomeWidgets\Pages\ManageHomeWidgets;
use App\Modules\Content\Models\Banner;
use App\Modules\Content\Models\HomeWidget;
use App\Modules\Content\Queries\PlaceBanners;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    Storage::fake(originalsDisk());
    Storage::fake(variantsDisk());
    $this->seed(RolesSeeder::class);
});

function actingAsAdmin(AdminRole $role): void
{
    test()->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole($role)->create(), 'admin');
}

describe('as a content editor', function (): void {
    beforeEach(function (): void {
        actingAsAdmin(AdminRole::ContentEditor);
    });

    it('creates a banner that leads to the product of the picked SKU', function (): void {
        $product = Product::factory()->active()->create();
        $sku = ProductVariant::factory()->for($product)->create();

        livewire(CreateBanner::class)
            ->fillForm([
                Banner::COLUMN_TITLE => 'حراج کرم',
                Banner::COLUMN_LINK_TYPE => LinkType::Product->value,
                'link_sku_id' => $sku->getId(),
                Banner::IMAGE_DESKTOP => [testImage(1920, 600, 'jpg')],
                Banner::IMAGE_MOBILE => [testImage(800, 400, 'jpg')],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Banner::query()->sole())
            ->getLinkType()->toBe(LinkType::Product)
            ->getLinkId()->toBe($product->getId())
            ->getDesktopImage()->not->toBeNull();
    });

    it('creates a banner that leads to a picked subcategory and keeps it on edit', function (): void {
        $subcategory = Subcategory::factory()->create();

        livewire(CreateBanner::class)
            ->fillForm([
                Banner::COLUMN_TITLE => 'نرمی دست در سرما',
                Banner::COLUMN_LINK_TYPE => LinkType::Subcategory->value,
                'link_subcategory_id' => $subcategory->getId(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $banner = Banner::query()->sole();
        expect($banner)->getLinkType()->toBe(LinkType::Subcategory)->getLinkId()->toBe($subcategory->getId());

        livewire(EditBanner::class, ['record' => $banner->getId()])
            ->assertSchemaStateSet(['link_subcategory_id' => $subcategory->getId()])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($banner->refresh()->getLinkId())->toBe($subcategory->getId());
    });

    it('takes 2:1 mobile artwork and refuses the old 4:5 shape', function (): void {
        $create = fn (int $height) => livewire(CreateBanner::class)
            ->fillForm([
                Banner::COLUMN_TITLE => 'حراج',
                Banner::COLUMN_LINK_TYPE => LinkType::BrandsList->value,
                Banner::IMAGE_DESKTOP => [testImage(1920, 600, 'jpg')],
                Banner::IMAGE_MOBILE => [testImage(800, $height, 'jpg')],
            ])
            ->call('create');

        $create(1000)->assertHasFormErrors([Banner::IMAGE_MOBILE]);
        $create(400)->assertHasNoFormErrors();
    });

    it('saves a banner without artwork', function (): void {
        livewire(CreateBanner::class)
            ->fillForm([Banner::COLUMN_TITLE => 'حراج', Banner::COLUMN_LINK_TYPE => LinkType::BrandsList->value])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Banner::query()->count())->toBe(1);
    });

    it('adds a slider widget with its banners', function (): void {
        $banner = Banner::factory()->create();

        livewire(ManageHomeWidgets::class)
            ->callAction(CreateAction::class, [
                HomeWidget::COLUMN_TYPE => HomeWidgetType::Slider->value,
                'banner_ids' => [['banner_id' => $banner->getId()]],
            ])
            ->assertHasNoFormErrors();

        $slider = HomeWidget::query()->sole();
        expect(app(PlaceBanners::class)->ids(BannerPlace::HomeWidget, $slider->getId()))->toBe([$banner->getId()]);
    });

    it('shows a slider widget\'s banners by name when editing it and keeps them on save', function (): void {
        [$first, $second] = Banner::factory()->count(2)->create()->all();
        $slider = HomeWidget::factory()->create([HomeWidget::COLUMN_TYPE => HomeWidgetType::Slider->value]);
        app(SetPlaceBanners::class)(BannerPlace::HomeWidget, $slider->getId(), [$second->getId(), $first->getId()]);

        $page = livewire(ManageHomeWidgets::class)->mountTableAction(EditAction::class, $slider);

        expect(array_values($page->instance()->mountedActions[0]['data']['banner_ids']))
            ->toEqual([['banner_id' => $second->getId()], ['banner_id' => $first->getId()]]);

        $page->callMountedTableAction()->assertHasNoFormErrors();

        expect(app(PlaceBanners::class)->ids(BannerPlace::HomeWidget, $slider->getId()))->toBe([$second->getId(), $first->getId()]);
    });

    it('adds a single banner widget with exactly one banner', function (): void {
        [$banner, $second] = Banner::factory()->count(2)->create()->all();

        livewire(ManageHomeWidgets::class)
            ->callAction(CreateAction::class, [
                HomeWidget::COLUMN_TYPE => HomeWidgetType::Banner->value,
                'banner_ids' => [['banner_id' => $banner->getId()], ['banner_id' => $second->getId()]],
            ]);

        expect(HomeWidget::query()->count())->toBe(0);

        livewire(ManageHomeWidgets::class)
            ->callAction(CreateAction::class, [
                HomeWidget::COLUMN_TYPE => HomeWidgetType::Banner->value,
                'banner_ids' => [['banner_id' => $banner->getId()]],
            ])
            ->assertHasNoFormErrors();

        $widget = HomeWidget::query()->sole();
        expect($widget->getType())->toBe(HomeWidgetType::Banner)
            ->and(app(PlaceBanners::class)->ids(BannerPlace::HomeWidget, $widget->getId()))->toBe([$banner->getId()]);
    });

    it('shows on the widget list why a widget is not on the home page', function (): void {
        $slider = HomeWidget::factory()->ofType(HomeWidgetType::Slider)->create();

        livewire(ManageHomeWidgets::class)->assertTableColumnStateSet('on_page', 'هیچ بنر فعالی ندارد', $slider);
    });

    it('orders the home page by dragging the widgets', function (): void {
        [$first, $second] = HomeWidget::factory()->count(2)->sequence([HomeWidget::COLUMN_SORT => 1], [HomeWidget::COLUMN_SORT => 2])->create();

        livewire(ManageHomeWidgets::class)->call('reorderTable', [$second->getId(), $first->getId()]);

        expect(HomeWidget::query()->live()->pluck(HomeWidget::COLUMN_ID)->all())->toBe([$second->getId(), $first->getId()]);
    });
});

it('keeps an operator out of collections, banners and the home page builder', function (string $page): void {
    actingAsAdmin(AdminRole::Operator);

    livewire($page)->assertForbidden();
})->with([
    'collections' => ListCollections::class,
    'banners' => ListBanners::class,
    'home page builder' => ManageHomeWidgets::class,
]);
