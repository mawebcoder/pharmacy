<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Models\ProductCategoryMove;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending move of one product for sale, still in its own subcategory, to another subcategory.
 *
 * @extends Factory<ProductCategoryMove>
 */
final class ProductCategoryMoveFactory extends Factory
{
    protected $model = ProductCategoryMove::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ProductCategoryMove::COLUMN_TO_SUBCATEGORY_ID => Subcategory::factory(),
            ProductCategoryMove::COLUMN_PRODUCT_IDS => fn (): array => [Product::factory()->active()->withVariants()->create()->getId()],
            ProductCategoryMove::COLUMN_BEFORE_SUBCATEGORY_IDS => fn (array $attributes): array => Product::query()->whereKey($attributes[ProductCategoryMove::COLUMN_PRODUCT_IDS])
                ->pluck(Product::COLUMN_PRIMARY_SUBCATEGORY_ID, 'id')->all(),
            ProductCategoryMove::COLUMN_RATIONALE => 'همهٔ ضد آفتاب‌ها در یک صفحه.',
            ProductCategoryMove::COLUMN_STATUS => SeoProposalStatus::Pending,
            ProductCategoryMove::COLUMN_PROPOSED_BY => 'agent:test',
        ];
    }
}
