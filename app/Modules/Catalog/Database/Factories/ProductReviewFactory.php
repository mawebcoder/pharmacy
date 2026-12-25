<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Enums\ProductReviewStatus;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * A pending, unseen comment on a new product. States: approved(), rejected(), viewed(), replied().
 *
 * @extends Factory<ProductReview>
 */
final class ProductReviewFactory extends Factory
{
    protected $model = ProductReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ProductReview::COLUMN_PRODUCT_ID => Product::factory(),
            // Catalog must not use Identity's models (C3 rule 1): a bare customer row unless one is given.
            ProductReview::COLUMN_CUSTOMER_ID => fn (): int => DB::table('customers')->insertGetId(['mobile' => '0912'.fake()->unique()->numerify('#######'), 'created_at' => now(), 'updated_at' => now()]),
            ProductReview::COLUMN_BODY => 'بافت سبکی دارد و زود جذب می‌شود؛ پوستم چرب نشد.',
            ProductReview::COLUMN_RATING => 4,
            ProductReview::COLUMN_STATUS => ProductReviewStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [ProductReview::COLUMN_STATUS => ProductReviewStatus::Approved]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [ProductReview::COLUMN_STATUS => ProductReviewStatus::Rejected]);
    }

    public function viewed(): static
    {
        return $this->state(fn (array $attributes): array => [ProductReview::COLUMN_VIEWED_AT => now()]);
    }

    public function replied(string $reply = 'ممنون از نظرتان؛ برای پوست خشک هم مناسب است.'): static
    {
        return $this->state(fn (array $attributes): array => [ProductReview::COLUMN_ADMIN_REPLY => $reply, ProductReview::COLUMN_REPLIED_AT => now()]);
    }
}
