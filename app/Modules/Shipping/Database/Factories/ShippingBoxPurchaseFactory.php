<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Database\Factories;

use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Models\ShippingBoxPurchase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * 100 boxes bought today at 100,000 rial each. Only the row: RecordShippingBoxPurchase also adds the stock.
 *
 * @extends Factory<ShippingBoxPurchase>
 */
final class ShippingBoxPurchaseFactory extends Factory
{
    protected $model = ShippingBoxPurchase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ShippingBoxPurchase::COLUMN_BOX_ID => ShippingBox::factory(),
            ShippingBoxPurchase::COLUMN_QUANTITY => 100,
            ShippingBoxPurchase::COLUMN_UNIT_PRICE => 100_000,
            ShippingBoxPurchase::COLUMN_SUPPLIER => null,
            ShippingBoxPurchase::COLUMN_PURCHASED_ON => now()->toDateString(),
        ];
    }
}
