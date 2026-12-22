<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Database\Factories;

use App\Modules\Shipping\Enums\BoxMovementReason;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Models\ShippingBoxMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A count that puts 10 boxes in stock.
 *
 * @extends Factory<ShippingBoxMovement>
 */
final class ShippingBoxMovementFactory extends Factory
{
    protected $model = ShippingBoxMovement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ShippingBoxMovement::COLUMN_BOX_ID => ShippingBox::factory(),
            ShippingBoxMovement::COLUMN_QUANTITY => 10,
            ShippingBoxMovement::COLUMN_REASON => BoxMovementReason::Count,
        ];
    }
}
