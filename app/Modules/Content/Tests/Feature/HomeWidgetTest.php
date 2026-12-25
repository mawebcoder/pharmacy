<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\AddProductsToCollection;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Livewire\RecentlyViewed;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Content\Actions\DeleteHomeWidget;
use App\Modules\Content\Actions\ReorderHomeWidgets;
use App\Modules\Content\Actions\SaveHomeWidget;
use App\Modules\Content\Actions\SetPlaceBanners;
use App\Modules\Content\Data\HomeWidgetData;
use App\Modules\Content\Enums\BannerPlace;
use App\Modules\Content\Enums\HomeWidgetType;
use App\Modules\Content\Exceptions\HomeWidgetChangeRefused;
use App\Modules\Content\Models\Banner;
use App\Modules\Content\Models\BannerPlacement;
use App\Modules\Content\Models\HomeWidget;
use App\Modules\Content\Queries\HomeWidgetItems;
use App\Modules\Media\Actions\AttachImage;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

/**
 * @param  array<string, mixed>  $data
 */
function saveWidget(array $data, ?HomeWidget $widget = null): HomeWidget
{
    return app(SaveHomeWidget::class)(HomeWidgetData::fromArray($data), $widget);
}

function titledWidget(string $title, int $sort = 0): HomeWidget
{
    return HomeWidget::factory()->ofType(HomeWidgetType::Trust, title: $title)->create([HomeWidget::COLUMN_SORT => $sort]);
}

describe('saving', function (): void {
    it('puts a new widget at the end of the page', function (): void {
        titledWidget('اول', sort: 4);

        $widget = saveWidget([HomeWidget::COLUMN_TYPE => 'trust']);

        expect($widget->getSort())->toBe(5);
    });

    it('keeps the chosen brands in order and only the settings of the type', function (): void {
        [$eucerin, $cinere] = Brand::factory()->count(2)->create();

        $widget = saveWidget([HomeWidget::COLUMN_TYPE => 'brands', 'brand_ids' => [$cinere->getId(), $eucerin->getId()], 'collection_id' => 5]);

        expect($widget->getSettings())->toBe(['brand_ids' => [$cinere->getId(), $eucerin->getId()]]);
    });

    it('refuses a collection rail without its collection', function (): void {
        expect(fn (): HomeWidget => saveWidget([HomeWidget::COLUMN_TYPE => 'collection']))->toThrow(HomeWidgetChangeRefused::class);
    });

    it('refuses no items or more than 6', function (int $count): void {
        $ids = Brand::factory()->count($count)->create()->map->getId()->all();

        expect(fn (): HomeWidget => saveWidget([HomeWidget::COLUMN_TYPE => 'brands', 'brand_ids' => $ids]))->toThrow(HomeWidgetChangeRefused::class);
    })->with(['none' => 0, 'seven' => 7]);

    it('saves the drag order', function (): void {
        [$first, $second, $third] = [titledWidget('اول', 1), titledWidget('دوم', 2), titledWidget('سوم', 3)];

        app(ReorderHomeWidgets::class)([$third->getId(), $first->getId(), $second->getId()]);

        expect(HomeWidget::query()->live()->get()->map->getTitleFa()->all())->toBe(['سوم', 'اول', 'دوم']);
    });

    it('takes a deleted slider\'s banners off the page and keeps them in the library', function (): void {
        $slider = HomeWidget::factory()->ofType(HomeWidgetType::Slider)->create();
        $banner = Banner::factory()->create();
        app(SetPlaceBanners::class)(BannerPlace::HomeWidget, $slider->getId(), [$banner->getId()]);

        app(DeleteHomeWidget::class)($slider);

        expect(HomeWidget::query()->count())->toBe(0)
            ->and(BannerPlacement::query()->count())->toBe(0)
            ->and($banner->fresh()->trashed())->toBeFalse();
    });
});

describe('home page', function (): void {
    it('shows a single banner widget as one banner, without the slider', function (): void {
        $widget = HomeWidget::factory()->ofType(HomeWidgetType::Banner)->create();
        [$banner] = Banner::factory()->count(2)->sequence([Banner::COLUMN_TITLE => 'حراج زمستان'], [Banner::COLUMN_TITLE => 'دومی'])->create()->all();
        app(SetPlaceBanners::class)(BannerPlace::HomeWidget, $widget->getId(), [$banner->getId(), Banner::query()->where(Banner::COLUMN_TITLE, 'دومی')->sole()->getId()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="حراج زمستان (1 از 1)"', escape: false)
            ->assertDontSee('دومی')
            ->assertDontSee('x-data="slider(', escape: false);
    });

    it('shows the live widgets in the admin order', function (): void {
        $this->freezeTime();
        titledWidget('دوم', 2);
        titledWidget('اول', 1);
        HomeWidget::factory()->ofType(HomeWidgetType::Trust, title: 'غیرفعال')->create([HomeWidget::COLUMN_IS_ACTIVE => false]);
        HomeWidget::factory()->ofType(HomeWidgetType::Trust, title: 'تمام‌شده')->create([HomeWidget::COLUMN_ENDS_AT => now()]);
        HomeWidget::factory()->ofType(HomeWidgetType::Trust, title: 'هنوز نه')->create([HomeWidget::COLUMN_STARTS_AT => now()->addMinute()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['اول', 'دوم'])
            ->assertDontSee('غیرفعال')
            ->assertDontSee('تمام‌شده')
            ->assertDontSee('هنوز نه');
    });

    it('leaves out widgets with nothing to show and then shows the welcome', function (): void {
        HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => ProductCollection::factory()->create()->getId()], 'کالکشن خالی')->create();
        HomeWidget::factory()->ofType(HomeWidgetType::Brands, ['brand_ids' => [Brand::factory()->inactive()->create()->getId()]], 'برندهای خاموش')->create();

        $this->get(route('home'))
            ->assertSee('ضمانت اصالت کالا')
            ->assertDontSee('کالکشن خالی')
            ->assertDontSee('برندهای خاموش');
    });

    it('sends only the first widgets with the page and loads each later one when it is reached', function (): void {
        titledWidget('اول', 1);
        titledWidget('دوم', 2);
        $third = titledWidget('سوم', 3);

        $this->get(route('home'))
            ->assertSeeInOrder(['اول', 'دوم'])
            ->assertDontSee('سوم')
            ->assertSee('x-intersect.once.margin.300px="$wire.load()"', escape: false);

        livewire('content::home-widget', ['widgetId' => $third->getId(), 'type' => HomeWidgetType::Trust->value])
            ->assertDontSee('سوم')
            ->call('load')
            ->assertSee('سوم')
            ->assertDontSee('x-intersect', escape: false);
    });

    it('loads nothing for a later widget that has nothing to show or is no longer live', function (Closure $makeWidget): void {
        $widget = $makeWidget();

        livewire('content::home-widget', ['widgetId' => $widget->getId(), 'type' => $widget->getType()->value])
            ->call('load')
            ->assertDontSee('پنهان');
    })->with([
        'slider without banners' => [fn (): HomeWidget => HomeWidget::factory()->ofType(HomeWidgetType::Slider, title: 'پنهان')->create()],
        'switched off' => [fn (): HomeWidget => HomeWidget::factory()->ofType(HomeWidgetType::Trust, title: 'پنهان')->create([HomeWidget::COLUMN_IS_ACTIVE => false])],
    ]);

    it('shows a welcome before any widget exists', function (): void {
        $this->get(route('home'))->assertOk()->assertSee('ضمانت اصالت کالا');
    });

    it('shows at most 6 brands in the chosen order', function (): void {
        $brands = collect(range(1, 7))->map(fn (int $number): Brand => Brand::factory()->create([Brand::COLUMN_NAME_FA => "برند شماره {$number}"]));
        HomeWidget::factory()->ofType(HomeWidgetType::Brands, ['brand_ids' => $brands->reverse()->map->getId()->values()->all()])->create();

        $this->get(route('home'))
            ->assertSeeInOrder(['برند شماره 7', 'برند شماره 6', 'برند شماره 2'])
            ->assertDontSee('برند شماره 1');
    });

    it('shows a collection rail with at most 6 products and a link to the collection', function (): void {
        $collection = ProductCollection::factory()->create([ProductCollection::COLUMN_SLUG => 'summer']);
        $products = collect(range(1, 7))->map(function (int $number): Product {
            $product = Product::factory()->active()->create([Product::COLUMN_NAME_FA => "محصول شماره {$number}"]);
            ProductVariant::factory()->for($product)->create();

            return $product;
        });
        app(AddProductsToCollection::class)($collection, $products->map->getId()->all());
        HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => $collection->getId()])->create();

        $this->get(route('home'))
            ->assertSeeInOrder(['محصول شماره 1', 'محصول شماره 6'])
            ->assertDontSee('محصول شماره 7')
            ->assertSee(route('collections.show', 'summer'))
            // Product pages and «مشاهده همه» start loading on hover, focus or touch (owner, 2026-11-28).
            ->assertSee('href="'.route('collections.show', 'summer').'" wire:navigate.hover', escape: false)
            ->assertSee('href="'.route('products.show', $products->first()).'"  wire:navigate.hover', escape: false);
    });

    it('loads the photos of a rail on the first screen with the page, without a placeholder', function (): void {
        Storage::fake(originalsDisk());
        Storage::fake(variantsDisk());
        $collection = ProductCollection::factory()->create();
        $products = collect(range(1, 6))->map(function (int $number): Product {
            $product = Product::factory()->active()->create();
            ProductVariant::factory()->for($product)->create();
            (void) app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200, 'jpg'));

            return $product;
        });
        app(AddProductsToCollection::class)($collection, $products->map->getId()->all());
        HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => $collection->getId()])->create();

        $html = $this->get(route('home'))->getContent();

        // The five a wide screen shows arrive with the page; the sixth stays lazy, behind its placeholder.
        expect(substr_count($html, 'decoding="sync"'))->toBe(5)
            ->and(substr_count($html, 'loading="lazy"'))->toBe(1)
            ->and(substr_count($html, 'data-placeholder'))->toBe(1);
    });

    it('shows each tag\'s photo beside its name and a tag without one as a plain chip', function (): void {
        Storage::fake(originalsDisk());
        Storage::fake(variantsDisk());
        $collagen = Tag::factory()->create([Tag::COLUMN_NAME_FA => 'کلاژن']);
        $photo = app(AttachImage::class)($collagen, Tag::IMAGE_PHOTO, testImage(256, 256, 'jpg'))->fresh();
        $iron = Tag::factory()->create([Tag::COLUMN_NAME_FA => 'آهن']);
        HomeWidget::factory()->ofType(HomeWidgetType::Tags, ['tag_ids' => [$collagen->getId(), $iron->getId()]])->create();

        $html = $this->get(route('home'))->assertSeeInOrder(['کلاژن', 'آهن'])->getContent();

        expect($html)->toContain($photo->url(96, 'webp'))
            ->and(substr_count($html, 'h-12 gap-2.5'))->toBe(1)
            ->and(substr_count($html, 'h-11 px-4'))->toBe(1);
    });

    it('shows a slider widget with its banners', function (): void {
        $slider = HomeWidget::factory()->ofType(HomeWidgetType::Slider)->create();
        app(SetPlaceBanners::class)(BannerPlace::HomeWidget, $slider->getId(), [Banner::factory()->create([Banner::COLUMN_TITLE => 'حراج تابستان'])->getId()]);

        $this->get(route('home'))->assertSee('aria-label="حراج تابستان (1 از 1)"', escape: false);
    });

    it('puts «بازدیدهای اخیر» on the page even after the first widgets, asking the browser without recording a product', function (): void {
        titledWidget('اول', 1);
        titledWidget('دوم', 2);
        HomeWidget::factory()->ofType(HomeWidgetType::RecentlyViewed)->create([HomeWidget::COLUMN_SORT => 3]);

        $this->get(route('home'))
            ->assertSee('$wire.show($store.recentlyViewed.ids)', escape: false)
            ->assertDontSee('$store.recentlyViewed.add(', escape: false)
            ->assertDontSee('x-intersect.once.margin.300px="$wire.load()"', escape: false);
    });

    it('shows the products the browser viewed that can be bought now, newest viewed first', function (): void {
        $older = Product::factory()->active()->withVariants()->create([Product::COLUMN_NAME_FA => 'شامپو قدیمی‌تر']);
        $newer = Product::factory()->active()->withVariants()->create([Product::COLUMN_NAME_FA => 'ضدآفتاب تازه']);
        $draft = Product::factory()->withVariants()->create([Product::COLUMN_NAME_FA => 'محصول پیش‌نویس']);
        $soldOut = Product::factory()->active()->has(ProductVariant::factory()->state([ProductVariant::COLUMN_STOCK_STATUS => StockStatus::OutOfStock]), 'variants')
            ->create([Product::COLUMN_NAME_FA => 'محصول ناموجود']);

        livewire(RecentlyViewed::class, ['title' => 'دیده‌های شما'])
            ->assertDontSee('دیده‌های شما')
            ->call('show', [$newer->getId(), 'x', $draft->getId(), $soldOut->getId(), $older->getId(), 999_999])
            ->assertSeeHtmlInOrder(['دیده‌های شما', 'ضدآفتاب تازه', 'شامپو قدیمی‌تر'])
            ->assertDontSee(['محصول پیش‌نویس', 'محصول ناموجود']);
    });

    it('shows nothing to a visitor who viewed no product', function (): void {
        livewire(RecentlyViewed::class)->call('show', [])->assertDontSee('بازدیدهای اخیر');
    });
});

it('tells the admin why a live widget is not shown', function (Closure $makeWidget, ?string $reason): void {
    expect(app(HomeWidgetItems::class)->hiddenReason($makeWidget()))->toBe($reason);
})->with([
    'trust is always shown' => [fn () => HomeWidget::factory()->create(), null],
    'inactive' => [fn () => HomeWidget::factory()->create([HomeWidget::COLUMN_IS_ACTIVE => false]), 'غیرفعال'],
    'schedule ended' => [fn () => HomeWidget::factory()->create([HomeWidget::COLUMN_ENDS_AT => now()->subMinute()]), 'خارج از زمان‌بندی'],
    'slider without banners' => [fn () => HomeWidget::factory()->ofType(HomeWidgetType::Slider)->create(), 'هیچ بنر فعالی ندارد'],
    'collection without stock' => [fn () => HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => ProductCollection::factory()->create()->getId()])->create(), 'کالکشن محصول موجودی ندارد'],
    'hidden collection' => [fn () => HomeWidget::factory()->ofType(HomeWidgetType::Collection, ['collection_id' => ProductCollection::factory()->inactive()->create()->getId()])->create(), 'کالکشن فعال نیست'],
    'inactive brands' => [fn () => HomeWidget::factory()->ofType(HomeWidgetType::Brands, ['brand_ids' => [Brand::factory()->inactive()->create()->getId()]])->create(), 'هیچ‌کدام از موارد انتخاب‌شده فعال نیست'],
]);
