<?php

declare(strict_types=1);

use App\Modules\Catalog\Filament\Resources\Brands\Pages\CreateBrand;
use App\Modules\Catalog\Filament\Resources\Brands\Pages\EditBrand;
use App\Modules\Catalog\Filament\Resources\Categories\Pages\EditCategory;
use App\Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use App\Modules\Catalog\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Modules\Catalog\Filament\Resources\Subcategories\Pages\EditSubcategory;
use App\Modules\Catalog\Filament\Resources\Tags\Pages\CreateTag;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Catalog\Queries\AdminOptions;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Media\Actions\AttachImage;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Storage::fake(originalsDisk());
    Storage::fake(variantsDisk());
});

describe('admin forms', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('admin');
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    });

    it('uploads a brand logo with the brand', function (): void {
        livewire(CreateBrand::class)
            ->fillForm([Brand::COLUMN_NAME_FA => 'اوسرین', Brand::COLUMN_NAME_EN => 'Eucerin', Brand::IMAGE_LOGO => testImage(800, 800)])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Brand::query()->sole()->getLogo()?->isReady())->toBeTrue();
    });

    it('rejects a logo that does not match the preset', function (): void {
        livewire(CreateBrand::class)
            ->fillForm([Brand::COLUMN_NAME_FA => 'اوسرین', Brand::IMAGE_LOGO => testImage(300, 150)])
            ->call('create')
            ->assertHasFormErrors([Brand::IMAGE_LOGO]);

        expect(Brand::query()->count())->toBe(0);
    });

    it('uploads a tag photo with the tag and shows it in the home widget\'s tag picker', function (): void {
        livewire(CreateTag::class)
            ->fillForm([Tag::COLUMN_NAME_FA => 'کلاژن', Tag::COLUMN_TYPE => 'nutrient', Tag::IMAGE_PHOTO => testImage(256, 256, 'jpg')])
            ->call('create')
            ->assertHasNoFormErrors();

        $tag = Tag::query()->sole();

        expect($tag->getPhoto()?->isReady())->toBeTrue()
            ->and(app(AdminOptions::class)->withImages('tag', [$tag->getId() => 'کلاژن'])[$tag->getId()])->toContain($tag->getPhoto()->url(96, 'webp'));
    });

    it('rejects a tag photo that is not square', function (): void {
        livewire(CreateTag::class)
            ->fillForm([Tag::COLUMN_NAME_FA => 'کلاژن', Tag::COLUMN_TYPE => 'nutrient', Tag::IMAGE_PHOTO => testImage(400, 256, 'jpg')])
            ->call('create')
            ->assertHasFormErrors([Tag::IMAGE_PHOTO]);
    });

    it('has no image fields in the category and subcategory forms', function (): void {
        $category = Category::factory()->create();
        $subcategory = Subcategory::factory()->of($category)->create();

        livewire(EditCategory::class, ['record' => $category->getRouteKey()])
            ->assertFormFieldDoesNotExist(Category::IMAGE_ICON)
            ->assertFormFieldDoesNotExist(Category::IMAGE_MENU_ICON)
            ->assertFormFieldDoesNotExist(Category::IMAGE_BANNER_DESKTOP)
            ->assertFormFieldDoesNotExist(Category::IMAGE_BANNER_MOBILE);
        livewire(EditSubcategory::class, ['record' => $subcategory->getRouteKey()])
            ->assertFormFieldDoesNotExist(Subcategory::IMAGE_ICON)
            ->assertFormFieldDoesNotExist(Subcategory::IMAGE_BANNER_DESKTOP)
            ->assertFormFieldDoesNotExist(Subcategory::IMAGE_BANNER_MOBILE);
    });

    it('uploads a SKU\'s own photo in the variant form and shows it in the variants table', function (): void {
        $product = Product::factory()->active()->create();
        $variant = ProductVariant::factory()->for($product)->create();

        livewire(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->callAction(TestAction::make(EditAction::class)->table($variant), [ProductVariant::IMAGE_PHOTO => testImage(1200, 1200)])
            ->assertHasNoFormErrors();

        $photo = $variant->fresh()->getPhoto();
        expect($photo?->isReady())->toBeTrue();

        livewire(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->assertTableColumnExists(ProductVariant::IMAGE_PHOTO);
    });

    it('offers the saved logo as a signed download under its uploaded name, and opens it full screen', function (): void {
        $brand = Brand::factory()->create();
        $logo = app(AttachImage::class)($brand, Brand::IMAGE_LOGO, testImage(800, 800, 'png', 'لوگو'));
        Storage::disk(originalsDisk())->buildTemporaryUrlsUsing(
            fn (string $path, DateTimeInterface $expiration, array $options): string => 'https://bucket.test/'.$path.'?'.http_build_query($options),
        );

        $page = livewire(EditBrand::class, ['record' => $brand->getRouteKey()]);
        $field = collect($page->instance()->form->getFlatFields(withHidden: true))->first(fn ($field): bool => $field->getName() === Brand::IMAGE_LOGO);
        $file = collect($field->getUploadedFiles())->first();

        expect($field->isOpenable())->toBeTrue()
            ->and($file['downloadableUrl'])->toStartWith('https://bucket.test/')
            ->and(urldecode($file['downloadableUrl']))->toContain('attachment; filename=')->toContain("utf-8''".rawurlencode('لوگو.png'));

        $this->get(EditBrand::getUrl(['record' => $brand]))->assertOk()->assertSee('window.hutanaImageViewer', escape: false);
    });
});

describe('storefront', function (): void {
    it('shows the brand logo on the brand page', function (): void {
        $brand = Brand::factory()->create([Brand::COLUMN_SLUG => 'eucerin']);
        $logo = app(AttachImage::class)($brand, Brand::IMAGE_LOGO, testImage(800, 800))->fresh();

        $this->get('/brands/eucerin')->assertOk()->assertSee($logo->url(320, 'webp'), escape: false)->assertSee('fetchpriority="high"', escape: false);
    });

    it('shows no category or subcategory images, not even ones stored earlier', function (): void {
        $category = Category::factory()->create([Category::COLUMN_SLUG => 'supplements']);
        $subcategory = Subcategory::factory()->of($category)->create();
        // The category page and the mega menu show only subcategories with a product for sale.
        ProductVariant::factory()->for(Product::factory()->active()->for($subcategory, 'primarySubcategory')->create())->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_PRICE => 1_000_000]);
        $imageUrls = [
            app(AttachImage::class)($category, Category::IMAGE_ICON, testImage(256, 256))->fresh()->url(96, 'webp'),
            app(AttachImage::class)($category, Category::IMAGE_MENU_ICON, testImage(64, 64))->fresh()->url(48, 'webp'),
            app(AttachImage::class)($category, Category::IMAGE_BANNER_DESKTOP, testImage(1920, 480, 'jpg'))->fresh()->url(1920, 'jpg'),
            app(AttachImage::class)($subcategory, Subcategory::IMAGE_ICON, testImage(256, 256))->fresh()->url(96, 'webp'),
        ];

        $pages = $this->get('/categories/supplements')->assertOk()->assertSee($subcategory->getNameFa())->getContent()
            .$this->get('/')->assertOk()->assertSee($subcategory->getNameFa())->getContent()
            .$this->get('/categories')->assertOk()->assertSee($category->getNameFa())->getContent();

        expect($imageUrls)->each->not->toBeNull();

        foreach ($imageUrls as $imageUrl) {
            expect($pages)->not->toContain($imageUrl);
        }
    });

    it('loads the first row of listing photos at once and lazy loads the rest', function (): void {
        Product::factory()->active()->count(5)->create()->each(function (Product $product): void {
            ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_PRICE => 1_000_000]);
            (void) app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200));
        });

        $content = $this->get(route('products.index'))->assertOk()->getContent();

        expect(substr_count($content, 'fetchpriority="high"'))->toBe(4)
            ->and(substr_count($content, 'loading="lazy"'))->toBe(1);
    });

    it('still shows brands without a logo', function (): void {
        Brand::factory()->create([Brand::COLUMN_NAME_FA => 'سینره', Brand::COLUMN_SLUG => 'cinere']);

        $this->get('/brands/cinere')->assertOk()->assertSee('سینره')->assertDontSee('<picture>', escape: false);
    });
});
