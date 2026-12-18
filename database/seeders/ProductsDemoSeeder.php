<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Database\Seeders\CategoriesSeeder;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Search\ProductSearchIndex;
use App\Modules\Pricing\Actions\SaveVariantPrices;
use App\Modules\Pricing\Data\PriceInput;
use App\Modules\Pricing\Enums\PriceChangeReason;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * 10 sample products for local work: each active, in a subcategory of the starting tree, with one active SKU
 * (LOCAL-0001 … LOCAL-0010) in stock with a price record. DatabaseSeeder runs it on a local machine only; it
 * never runs in production and refuses to run twice.
 *
 *   php artisan db:seed --class=ProductsDemoSeeder
 */
final class ProductsDemoSeeder extends Seeder
{
    public const string MARKER_SKU = 'LOCAL-0001';

    private const array BRANDS = ['نیلوفر', 'آریا درم', 'سپیدار', 'ماهان', 'رویش'];

    private const array PRODUCT_NAMES = [
        'کرم آبرسان صورت', 'سرم ویتامین C', 'شامپو ضدریزش', 'ضدآفتاب SPF50', 'قرص ویتامین D3',
        'کپسول امگا ۳', 'ژل شستشوی صورت', 'ماسک موی ترمیم‌کننده', 'لوسیون بدن', 'خمیردندان سفیدکننده',
    ];

    private const array VARIANT_TITLES = ['۵۰ میلی‌لیتر', '۳۰ میلی‌لیتر', '۲۰۰ میلی‌لیتر', '۵۰ میلی‌لیتر', '۶۰ عددی'];

    public function run(SaveVariantPrices $savePrices): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('ProductsDemoSeeder adds sample products and does not run in production.');
        }

        if (ProductVariant::query()->withTrashed()->where(ProductVariant::COLUMN_SKU, self::MARKER_SKU)->exists()) {
            $this->command?->warn('Sample products are already there; nothing added.');

            return;
        }

        $this->call(CategoriesSeeder::class);

        $subcategories = Subcategory::query()->orderBy(Subcategory::COLUMN_ID)->limit(count(self::PRODUCT_NAMES))->get();
        $brands = [];

        foreach (self::BRANDS as $index => $name) {
            $number = $index + 1;
            $brands[] = Brand::query()->firstOrCreate(
                [Brand::COLUMN_SLUG => "local-brand-{$number}"],
                Brand::factory()->raw([Brand::COLUMN_NAME_FA => $name, Brand::COLUMN_NAME_EN => "Local Brand {$number}"]),
            );
        }

        $priceInputs = [];
        $products = [];

        foreach (self::PRODUCT_NAMES as $index => $name) {
            $number = $index + 1;
            $subcategory = $subcategories[$index % $subcategories->count()];
            $price = (25 + 15 * $index) * 10_000;

            $product = Product::factory()->active()->create([
                Product::COLUMN_NAME_FA => $name,
                Product::COLUMN_NAME_EN => "Local Product {$number}",
                Product::COLUMN_SLUG => "local-product-{$number}",
                Product::COLUMN_BRAND_ID => $brands[$index % count($brands)]->getId(),
                Product::COLUMN_PRIMARY_CATEGORY_ID => $subcategory->getCategoryId(),
                Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $subcategory->getId(),
            ]);

            $variant = ProductVariant::factory()->for($product)->create([
                ProductVariant::COLUMN_SKU => sprintf('LOCAL-%04d', $number),
                ProductVariant::COLUMN_TITLE_FA => self::VARIANT_TITLES[$index % count(self::VARIANT_TITLES)],
                ProductVariant::COLUMN_OFFICIAL_PRICE => $price,
                ProductVariant::COLUMN_PRICE => $price,
                ProductVariant::COLUMN_STOCK_STATUS => StockStatus::Available,
                ProductVariant::COLUMN_IS_ACTIVE => true,
            ]);
            $product->setDefaultVariantId($variant->getId())->save();

            $priceInputs[$variant->getId()] = new PriceInput($price);
            $products[] = $product;
        }

        // Price records now, so the SKUs are for sale as soon as seeding ends.
        $savePrices($priceInputs, PriceChangeReason::Initial);

        foreach ($products as $product) {
            ProductSearchIndex::refresh($product->fresh() ?? $product);
        }

        $this->command?->info('Sample products added: 10 active products, each with an active SKU (LOCAL-0001 … LOCAL-0010).');
    }
}
