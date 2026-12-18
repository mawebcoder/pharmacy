<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\SetStockHold;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\Data\ProductData;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Pricing\Actions\CalculateVariantPrice;
use App\Modules\Pricing\Actions\SaveVariantPrices;
use App\Modules\Pricing\Data\PriceInput;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Pricing\Exceptions\PriceRefused;
use App\Modules\Pricing\Jobs\RecalculateVariantPrices;
use App\Modules\Pricing\Models\VariantPrice;
use Illuminate\Support\Facades\Queue;

/**
 * A SKU of an active product with no price record yet (legacy price 999,000 toman, out of stock).
 */
function unpricedSku(): ProductVariant
{
    return ProductVariant::factory()->for(Product::factory()->active())->create([
        ProductVariant::COLUMN_OFFICIAL_PRICE => null,
        ProductVariant::COLUMN_PRICE => 9_990_000,
        ProductVariant::COLUMN_STOCK_STATUS => StockStatus::OutOfStock,
    ]);
}

function savePrice(ProductVariant $sku, ?int $box, ?float $discount = null, ?int $selling = null): void
{
    app(SaveVariantPrices::class)([$sku->getId() => new PriceInput($box, $discount, $selling)], PriceChangeReason::PriceChanged);
}

function latestRecord(ProductVariant $sku): VariantPrice
{
    return VariantPrice::query()->where(VariantPrice::COLUMN_VARIANT_ID, $sku->getId())->latest(VariantPrice::COLUMN_ID)->firstOrFail();
}

describe('price records', function (): void {
    it('records the box and selling prices, and MySQL works the discount out', function (): void {
        $sku = unpricedSku();

        savePrice($sku, 10_000_000, selling: 8_800_000);

        expect(latestRecord($sku))
            ->getCompareAtPrice()->toBe(10_000_000)
            ->getPrice()->toBe(8_800_000)
            ->getDiscount()->toBe(1_200_000)
            ->discountPercent()->toBe(12.0)
            ->getReason()->toBe(PriceChangeReason::Initial)
            ->and($sku->fresh())
            ->getPrice()->toBe(8_800_000)
            ->getOfficialPrice()->toBe(10_000_000)
            ->getCurrentPriceId()->toBe(latestRecord($sku)->getId())
            ->getStockStatus()->toBe(StockStatus::Available);
    });

    it('fills the selling price from a discount %, rounded down to a whole 1,000 toman', function (): void {
        $sku = unpricedSku();

        // 987,600 × 0.90 = 888,840 → 888,000 toman.
        savePrice($sku, 9_876_000, discount: 10);

        expect(latestRecord($sku)->getPrice())->toBe(8_880_000);
    });

    it('sells at exactly the box price without a selling price or discount', function (): void {
        $sku = unpricedSku();

        savePrice($sku, 9_876_500);

        expect(latestRecord($sku))->getPrice()->toBe(9_876_500)->getDiscount()->toBe(0);
    });

    it('keeps the current discount % when only a new box price is given', function (): void {
        $sku = unpricedSku();
        savePrice($sku, 10_000_000, selling: 8_800_000);

        savePrice($sku, 11_000_000);

        // 1,100,000 less the 12 % kept = 968,000 toman.
        expect(latestRecord($sku))->getCompareAtPrice()->toBe(11_000_000)->getPrice()->toBe(9_680_000)->getReason()->toBe(PriceChangeReason::PriceChanged);
    });

    it('writes no record when nothing changes', function (): void {
        $sku = unpricedSku();
        savePrice($sku, 10_000_000, selling: 8_800_000);

        savePrice($sku, 10_000_000, selling: 8_800_000);

        expect(VariantPrice::query()->count())->toBe(1);
    });

    it('refuses a price input that breaks a rule', function (?int $box, ?float $discount, ?int $selling, string $reason): void {
        $sku = unpricedSku();

        expect(fn () => savePrice($sku, $box, $discount, $selling))->toThrow(PriceRefused::class, $reason)
            ->and(VariantPrice::query()->count())->toBe(0);
    })->with([
        'selling price above the box price' => [10_000_000, null, 10_000_010, 'نمی‌تواند بیشتر از قیمت روی جعبه'],
        'discount of 100 %' => [10_000_000, 100.0, null, 'بین ۰ و ۹۹'],
        'selling price without a box price' => [null, null, 8_800_000, 'اول قیمت روی جعبه'],
    ]);

    it('flags a change of more than 15 %', function (): void {
        $sku = unpricedSku();
        savePrice($sku, 10_000_000);

        savePrice($sku, 10_000_000, selling: 8_000_000);

        expect(latestRecord($sku)->hasFlag(VariantPrice::FLAG_CHANGE_OVER_15_PERCENT))->toBeTrue();
    });
});

describe('stock', function (): void {
    it('is out of stock and keeps its last price without a box price', function (): void {
        $sku = unpricedSku();
        $sku->setStockStatus(StockStatus::Available)->save();

        savePrice($sku, null);

        expect($sku->fresh())->getStockStatus()->toBe(StockStatus::OutOfStock)->getPrice()->toBe(9_990_000)
            ->and(VariantPrice::query()->count())->toBe(0);
    });

    it('stays out of stock while held by hand, whatever its price', function (): void {
        $sku = unpricedSku();
        app(SetStockHold::class)([$sku->getId()], true);

        savePrice($sku, 10_000_000);

        expect($sku->fresh())->getStockStatus()->toBe(StockStatus::OutOfStock)->getPrice()->toBe(10_000_000);
    });
});

describe('haraj', function (): void {
    it('takes the product\'s haraj percentage unless the SKU has its own, and 0 means no haraj', function (?float $own, ?int $sale): void {
        $sku = unpricedSku();
        $sku->getProduct()->setHarajPercent(15)->save();
        $sku->setHarajPercent($own)->save();

        savePrice($sku, 10_000_000, selling: 9_000_000);

        expect($sku->fresh()->getSalePrice())->toBe($sale)
            ->and(latestRecord($sku)->getSalePrice())->toBe($sale);
    })->with([
        'inherits 15%' => [null, 7_650_000],
        'own 20%' => [20, 7_200_000],
        'own 0: no haraj' => [0, null],
    ]);

    it('reprices a product\'s SKUs from their latest records on the pricing queue when its haraj changes', function (): void {
        $sku = unpricedSku();
        savePrice($sku, 10_000_000, selling: 9_000_000);
        $product = $sku->getProduct();
        Queue::fake();

        $_ = app(UpdateProduct::class)($product, ProductData::fromArray([...$product->attributesToArray(), Product::COLUMN_STATUS => ProductStatus::Draft->value, Product::COLUMN_HARAJ_PERCENT => 10]));

        Queue::assertPushedOn('pricing', RecalculateVariantPrices::class);

        (new RecalculateVariantPrices([$sku->getId()], PriceChangeReason::HarajChanged))->handle(app(SaveVariantPrices::class));

        expect(latestRecord($sku))->getPrice()->toBe(9_000_000)->getSalePrice()->toBe(8_100_000)->getReason()->toBe(PriceChangeReason::HarajChanged);
    });

    it('rounds the haraj price down to whole toman', function (): void {
        expect(CalculateVariantPrice::harajPrice(1_234_565, 12.5))->toBe(1_080_240);
    });

    it('rounds the box price from a net price and margin up to 1,000 toman, and keeps an exact one', function (): void {
        expect(CalculateVariantPrice::boxPriceFromNet(6_375_490, 15))->toBe(7_340_000)
            ->and(CalculateVariantPrice::boxPriceFromNet(10_000_000, 10))->toBe(11_000_000);
    });
});
