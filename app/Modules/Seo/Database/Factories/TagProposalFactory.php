<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\TagProposalAction;
use App\Modules\Seo\Models\TagProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending proposal for a new, not featured need tag with one product for sale.
 *
 * @extends Factory<TagProposal>
 */
final class TagProposalFactory extends Factory
{
    protected $model = TagProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TagProposal::COLUMN_ACTION => TagProposalAction::Create,
            TagProposal::COLUMN_TAG_ID => null,
            TagProposal::COLUMN_NAME_FA => 'پوست خشک',
            TagProposal::COLUMN_NAME_EN => 'Dry Skin',
            TagProposal::COLUMN_SLUG => 'dry-skin',
            TagProposal::COLUMN_TYPE => TagType::Need,
            TagProposal::COLUMN_IS_FEATURED => false,
            TagProposal::COLUMN_PRODUCT_IDS => fn (): array => [Product::factory()->active()->withVariants()->create()->getId()],
            TagProposal::COLUMN_RATIONALE => 'جست‌وجوی پرتکرار برای پوست خشک.',
            TagProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
            TagProposal::COLUMN_PROPOSED_BY => 'agent:test',
        ];
    }
}
