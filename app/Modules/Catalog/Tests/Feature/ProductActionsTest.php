<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\DeleteProduct;
use App\Modules\Catalog\Actions\DeleteProductVariant;
use App\Modules\Catalog\Actions\LinkProducts;
use App\Modules\Catalog\Actions\RestoreProduct;
use App\Modules\Catalog\Actions\SaveProductVariant;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\Data\ProductData;
use App\Modules\Catalog\Data\ProductVariantData;
use App\Modules\Catalog\Enums\ProductRelationType;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Exceptions\ProductChangeRefused;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Support\ProductActivation;
use App\Modules\Media\Actions\AttachImage;
use App\Modules\Pricing\Models\VariantPrice;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake(originalsDisk());
    Storage::fake(variantsDisk());
});

function productData(Product $product, array $overrides = []): ProductData
{
    return ProductData::fromArray([
        Product::COLUMN_NAME_FA => $product->getNameFa(),
        Product::COLUMN_NAME_EN => $product->getNameEn(),
        Product::COLUMN_BRAND_ID => $product->getBrandId(),
        Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $product->getPrimarySubcategoryId(),
        Product::COLUMN_PRODUCT_TYPE => $product->getProductType(),
        Product::COLUMN_STATUS => $product->getStatus(),
        ...$overrides,
    ]);
}

function variantData(array $overrides = []): ProductVariantData
{
    return ProductVariantData::fromArray([
        ProductVariant::COLUMN_TITLE_FA => '۵۰ میلی‌لیتر',
        ProductVariant::COLUMN_OFFICIAL_PRICE => 4_850_000,
        ProductVariant::COLUMN_PRICE => 4_600_000,
        ProductVariant::COLUMN_STOCK_STATUS => 'available',
        ...$overrides,
    ]);
}

/**
 * A product that passes every activation check: an active variant with a price and a photo.
 */
function readyProduct(array $state = []): Product
{
    $product = Product::factory()->withVariants()->create($state);
    $photo = app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200, 'jpg'));
    expect($photo->getPresetName())->toBe('product');

    return $product->fresh();
}

describe('creating', function (): void {
    it('creates a draft product with its first SKU, its subcategories and a slug from the English name', function (): void {
        $brand = Brand::factory()->create();
        [$primary, $extra] = Subcategory::factory()->count(2)->create();

        $product = app(CreateProduct::class)(ProductData::fromArray([
            Product::COLUMN_NAME_FA => 'کرم مرطوب‌کننده اوره ۱۰٪',
            Product::COLUMN_NAME_EN => 'UreaRepair Plus 10% Cream',
            Product::COLUMN_BRAND_ID => $brand->getId(),
            Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $primary->getId(),
            'subcategory_ids' => [$primary->getId(), $extra->getId()],
            Product::COLUMN_PRODUCT_TYPE => 'cosmetic',
        ]), variantData());

        expect($product)
            ->getSlug()->toBe('urearepair-plus-10-cream')
            ->getStatus()->toBe(ProductStatus::Draft)
            ->getDefaultVariantId()->toBe($product->variants()->sole()->getId())
            // The main category is the main subcategory's (owner, 2026-11-15).
            ->getPrimaryCategoryId()->toBe($primary->getCategoryId())
            // No supplier yet: sold at its printed price (roadmap D3.2).
            ->and($product->variants()->sole())->getPrice()->toBe(4_850_000)->getStockStatus()->toBe(StockStatus::Available)
            ->and($product->subcategories()->pluck('subcategories.id')->all())->toBe([$extra->getId()]);
    });

    // Owner, 2026-11-27: the catalog import saves products without a subcategory as drafts; the admin form requires it.
    it('saves a product without a main subcategory as a draft that cannot be activated', function (): void {
        $data = ProductData::fromArray([
            Product::COLUMN_NAME_FA => 'استامینوفن ۵۰۰',
            Product::COLUMN_BRAND_ID => Brand::factory()->create()->getId(),
            Product::COLUMN_PRODUCT_TYPE => 'otc',
        ]);

        $product = app(CreateProduct::class)($data, variantData());

        expect($product->getPrimarySubcategoryId())->toBeNull()
            ->and($product->getPrimaryCategoryId())->toBeNull()
            ->and($product->getStatus())->toBe(ProductStatus::Draft)
            ->and(fn () => ProductActivation::assertAllowed($product))->toThrow(ProductChangeRefused::class, 'زیردسته اصلی مشخص نیست');
    });

    it('moves a product to the category of its new main subcategory', function (): void {
        $product = Product::factory()->create();
        $other = Subcategory::factory()->create();

        $updated = app(UpdateProduct::class)($product, productData($product, [Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $other->getId()]));

        expect($updated->fresh())
            ->getPrimarySubcategoryId()->toBe($other->getId())
            ->getPrimaryCategoryId()->toBe($other->getCategoryId());
    });

    it('creates nothing when the first SKU breaks a price rule', function (): void {
        $data = ProductData::fromArray([
            Product::COLUMN_NAME_FA => 'استامینوفن ۵۰۰',
            Product::COLUMN_BRAND_ID => Brand::factory()->create()->getId(),
            Product::COLUMN_PRIMARY_SUBCATEGORY_ID => Subcategory::factory()->create()->getId(),
            Product::COLUMN_PRODUCT_TYPE => 'otc',
        ]);

        expect(fn () => app(CreateProduct::class)($data, variantData([ProductVariant::COLUMN_OFFICIAL_PRICE => null])))
            ->toThrow(ProductChangeRefused::class);

        expect(Product::withTrashed()->count())->toBe(0)
            ->and(ProductVariant::withTrashed()->count())->toBe(0);
    });

    it('needs a prescription exactly when the product is a prescription medicine', function (): void {
        $product = Product::factory()->create();

        expect($product->requiresPrescription())->toBeFalse()
            ->and(app(UpdateProduct::class)($product, productData($product, [Product::COLUMN_PRODUCT_TYPE => 'rx']))->requiresPrescription())->toBeTrue();
    });
});

describe('activating', function (): void {
    it('activates a product that has a brand, category, active priced variant and photo', function (): void {
        $product = readyProduct();

        $activated = app(UpdateProduct::class)($product, productData($product, [Product::COLUMN_STATUS => 'active']));

        expect($activated->fresh()->getStatus())->toBe(ProductStatus::Active);
    });

    it('refuses to activate a product that is missing something', function (Closure $prepare, string $reason): void {
        $product = $prepare();

        expect(fn () => app(UpdateProduct::class)($product, productData($product, [Product::COLUMN_STATUS => 'active'])))
            ->toThrow(ProductChangeRefused::class, $reason);

        expect($product->fresh()->getStatus())->toBe(ProductStatus::Draft);
    })->with([
        'prescription medicine' => [fn (): Product => readyProduct([Product::COLUMN_PRODUCT_TYPE => ProductType::Rx]), 'داروهای نیازمند نسخه'],
        'no variant' => [fn (): Product => Product::factory()->create(), 'تنوع فعال'],
        'only inactive variants' => [fn (): Product => Product::factory()->has(ProductVariant::factory()->inactive(), 'variants')->create(), 'تنوع فعال'],
        'no photo' => [fn (): Product => Product::factory()->withVariants()->create(), 'تصویر'],
    ]);

    it('sells OTC medicines (owner decision, 2026-11-07)', function (): void {
        $product = readyProduct([Product::COLUMN_PRODUCT_TYPE => ProductType::Otc]);

        $activated = app(UpdateProduct::class)($product, productData($product, [Product::COLUMN_STATUS => 'active']));

        expect($activated->isActive())->toBeTrue();
    });

    it('stops OTC sales when OTC is listed as unsellable', function (): void {
        config(['catalog.unsellable_product_types' => ['rx', 'otc']]);
        $product = readyProduct([Product::COLUMN_PRODUCT_TYPE => ProductType::Otc]);

        expect(fn () => app(UpdateProduct::class)($product, productData($product, [Product::COLUMN_STATUS => 'active'])))
            ->toThrow(ProductChangeRefused::class);
    });

    it('refuses to turn an active product into a prescription medicine', function (): void {
        $product = readyProduct([Product::COLUMN_STATUS => ProductStatus::Active]);

        expect(fn () => app(UpdateProduct::class)($product, productData($product, [Product::COLUMN_PRODUCT_TYPE => 'rx'])))
            ->toThrow(ProductChangeRefused::class);

        expect($product->fresh()->getProductType())->toBe(ProductType::Cosmetic);
    });
});

describe('variants', function (): void {
    it('creates two variants with generated SKUs from the brand name', function (): void {
        $product = Product::factory()->for(Brand::factory()->state([Brand::COLUMN_NAME_EN => 'Eucerin']))->create();

        $first = app(SaveProductVariant::class)($product, variantData());
        $second = app(SaveProductVariant::class)($product, variantData([ProductVariant::COLUMN_TITLE_FA => '۲۰۰ میلی‌لیتر']));

        expect($first->getSku())->toBe(sprintf('EUC-%06d-01', $product->getId()))
            ->and($second->getSku())->toBe(sprintf('EUC-%06d-02', $product->getId()))
            ->and($product->variants()->count())->toBe(2);
    });

    it('enforces the price input rules', function (Closure $makeProduct, array $input, string $reason): void {
        expect(fn () => app(SaveProductVariant::class)($makeProduct(), variantData($input)))->toThrow(ProductChangeRefused::class, $reason);
    })->with([
        'haraj without a box price' => [fn () => Product::factory()->create(), [ProductVariant::COLUMN_OFFICIAL_PRICE => null, ProductVariant::COLUMN_HARAJ_PERCENT => 10], 'اول قیمت روی جعبه'],
        'medicine without a box price' => [fn () => Product::factory()->otc()->create(), [ProductVariant::COLUMN_OFFICIAL_PRICE => null], 'قیمت مصرف‌کننده'],
        'selling price above the box price' => [fn () => Product::factory()->create(), [ProductVariantData::FIELD_SELLING_PRICE => 5_000_000], 'نمی‌تواند بیشتر از قیمت روی جعبه'],
        'discount of 100 %' => [fn () => Product::factory()->create(), [ProductVariantData::FIELD_DISCOUNT_PERCENT => 100], 'بین ۰ و ۹۹'],
    ]);

    it('refuses a haraj percentage outside 0 to 90', function (): void {
        $product = Product::factory()->withVariants()->create();
        $variant = $product->variants()->sole();

        expect(fn () => app(SaveProductVariant::class)($product, variantData([ProductVariant::COLUMN_HARAJ_PERCENT => 95]), $variant))
            ->toThrow(ProductChangeRefused::class, 'درصد حراج');
    });

    it('sells a new SKU without a discount or selling price at its box price, in stock', function (): void {
        $variant = app(SaveProductVariant::class)(Product::factory()->create(), variantData());

        expect($variant->fresh())->getPrice()->toBe(4_850_000)->getOfficialPrice()->toBe(4_850_000)->getStockStatus()->toBe(StockStatus::Available)
            ->and(VariantPrice::query()->sole())->getCompareAtPrice()->toBe(4_850_000)->getPrice()->toBe(4_850_000);
    });

    it('keeps the last variant of a draft product', function (): void {
        $product = Product::factory()->withVariants()->create();
        $variant = $product->variants()->sole();

        expect(fn () => app(DeleteProductVariant::class)($variant))
            ->toThrow(ProductChangeRefused::class, 'آخرین تنوع');

        expect($variant->fresh()->trashed())->toBeFalse();
    });

    it('keeps the last active variant of an active product', function (): void {
        $product = readyProduct([Product::COLUMN_STATUS => ProductStatus::Active]);
        $variant = $product->variants()->sole();

        expect(fn () => app(DeleteProductVariant::class)($variant))->toThrow(ProductChangeRefused::class)
            ->and(fn () => app(SaveProductVariant::class)($product, variantData([ProductVariant::COLUMN_IS_ACTIVE => false]), $variant))->toThrow(ProductChangeRefused::class);

        expect($variant->fresh())->trashed()->toBeFalse()->isActive()->toBeTrue();
    });
});

describe('deleting and links', function (): void {
    it('moves a product with its variants to the trash and brings them back hidden', function (): void {
        $product = Product::factory()->withVariants(2)->active()->create();

        app(DeleteProduct::class)($product);
        expect(ProductVariant::onlyTrashed()->count())->toBe(2);

        app(RestoreProduct::class)($product->fresh());
        expect($product->fresh())
            ->trashed()->toBeFalse()
            ->getStatus()->toBe(ProductStatus::Hidden)
            ->and(ProductVariant::query()->count())->toBe(2);
    });

    it('links related products once and never to themselves', function (): void {
        [$product, $other] = Product::factory()->count(2)->create();

        $first = app(LinkProducts::class)($product, $other->getId(), ProductRelationType::Alternative);
        $again = app(LinkProducts::class)($product, $other->getId(), ProductRelationType::Alternative);

        expect($again->getId())->toBe($first->getId())
            ->and($product->productRelations()->count())->toBe(1)
            ->and(fn () => app(LinkProducts::class)($product, $product->getId(), ProductRelationType::Related))->toThrow(ProductChangeRefused::class);
    });
});
