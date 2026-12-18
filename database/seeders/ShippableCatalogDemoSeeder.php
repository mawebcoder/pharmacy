<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Pricing\Actions\SaveVariantPrices;
use App\Modules\Pricing\Data\PriceInput;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Shipping\Actions\SaveVariantBoxCapacities;
use App\Modules\Shipping\Data\BoxSpec;
use App\Modules\Shipping\Database\Seeders\TipaxCartonsSeeder;
use App\Modules\Shipping\Models\VariantBoxCapacity;
use App\Modules\Shipping\Queries\ActiveBoxes;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Makes every SKU checkout-ready, so shipping can be priced from our packing (roadmap S31, S34): a weight, how many
 * pieces fit each active carton, in stock, and a price record (a SKU without a box price gets its current price as
 * one). Only what is missing is filled;
 * a SKU the admin already set up keeps its values. Without products it first adds the home page samples. Local and
 * testing only.
 *
 *   php artisan db:seed --class=ShippableCatalogDemoSeeder
 */
final class ShippableCatalogDemoSeeder extends Seeder
{
    /**
     * Sample weights (g) handed out in turn to SKUs without one: a serum, a cream, a shampoo, a supplement jar, a
     * large lotion.
     */
    private const array WEIGHTS_G = [120, 250, 400, 650, 900];

    /**
     * Space one piece takes (cm³) by weight: up to 200 g, up to 500 g, heavier. Only 80% of a carton is usable.
     */
    private const array PIECE_VOLUMES_CM3 = [200 => 250, 500 => 700, PHP_INT_MAX => 1_600];

    private const float USABLE_SHARE = 0.8;

    public function run(ActiveBoxes $activeBoxes, SaveVariantBoxCapacities $saveCapacities, SaveVariantPrices $savePrices): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('ShippableCatalogDemoSeeder adds sample data and does not run in production.');
        }

        $this->call(TipaxCartonsSeeder::class);

        if (! Product::query()->exists()) {
            $this->call(HomePageDemoSeeder::class);
        }

        $boxes = $activeBoxes->specs();
        $withCapacities = VariantBoxCapacity::query()->distinct()->pluck(VariantBoxCapacity::COLUMN_VARIANT_ID)->flip();
        $filled = ['weight' => 0, 'boxes' => 0, 'price' => 0];
        $priceInputs = [];

        foreach (ProductVariant::query()->orderBy(ProductVariant::COLUMN_ID)->get() as $index => $variant) {
            $priceInputs[$variant->getId()] = null;

            if ($variant->getWeightG() === null) {
                $variant->setWeightG(self::WEIGHTS_G[$index % count(self::WEIGHTS_G)]);
                $filled['weight']++;
            }

            $variant->setStockStatus(StockStatus::Available)->save();
            $weight = (int) $variant->getWeightG();

            if (! isset($withCapacities[$variant->getId()])) {
                $saveCapacities($variant->getId(), $this->capacities($weight, $boxes));
                $filled['boxes']++;
            }

            if ($variant->getOfficialPrice() === null && $variant->getPrice() > 0) {
                $priceInputs[$variant->getId()] = new PriceInput($variant->getPrice());
                $filled['price']++;
            }
        }

        // Price records now, not in the background, so checkout works as soon as seeding ends.
        $savePrices($priceInputs, PriceChangeReason::Recalculated);

        $this->command?->info(sprintf(
            'SKUs: %d · weight filled: %d · carton numbers filled: %d · box price added: %d',
            count($priceInputs),
            $filled['weight'],
            $filled['boxes'],
            $filled['price'],
        ));
    }

    /**
     * How many pieces of this weight fit each carton by space; the packer applies each carton's weight limit.
     *
     * @param  list<BoxSpec>  $boxes
     * @return array<int, int|null> box id => pieces (null: does not fit)
     */
    private function capacities(int $weightG, array $boxes): array
    {
        $pieceVolume = max(self::PIECE_VOLUMES_CM3);

        foreach (self::PIECE_VOLUMES_CM3 as $upToG => $volume) {
            if ($weightG <= $upToG) {
                $pieceVolume = $volume;

                break;
            }
        }

        $capacities = [];

        foreach ($boxes as $box) {
            $pieces = (int) floor($box->volume() * self::USABLE_SHARE / $pieceVolume);
            $capacities[$box->id] = $pieces > 0 ? $pieces : null;
        }

        return $capacities;
    }
}
