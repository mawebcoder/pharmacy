<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Catalog\Models\Category;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Models\SeoProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending SEO title proposed for a new category whose title is still empty.
 *
 * @extends Factory<SeoProposal>
 */
final class SeoProposalFactory extends Factory
{
    protected $model = SeoProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            SeoProposal::COLUMN_ENTITY_TYPE => SeoEntityType::Category,
            SeoProposal::COLUMN_ENTITY_ID => fn (): int => Category::factory()->create()->getId(),
            SeoProposal::COLUMN_URL => 'https://hutana.ir/categories/supplements',
            SeoProposal::COLUMN_FIELD => Category::COLUMN_SEO_TITLE,
            SeoProposal::COLUMN_BEFORE => null,
            SeoProposal::COLUMN_AFTER => 'خرید مکمل غذایی و ویتامین اصل',
            SeoProposal::COLUMN_RATIONALE => 'عنوان سئو خالی است.',
            SeoProposal::COLUMN_FLAGS => [],
            SeoProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
            SeoProposal::COLUMN_PROPOSED_BY => 'agent:test',
        ];
    }

    public function ymyl(): static
    {
        return $this->state([SeoProposal::COLUMN_FLAGS => [SeoProposal::FLAG_YMYL_REVIEW]]);
    }
}
