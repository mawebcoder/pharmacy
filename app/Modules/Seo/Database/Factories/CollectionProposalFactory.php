<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Catalog\Models\Product;
use App\Modules\Seo\Enums\CollectionProposalAction;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Models\CollectionProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending proposal for a new, hidden collection with one product for sale.
 *
 * @extends Factory<CollectionProposal>
 */
final class CollectionProposalFactory extends Factory
{
    protected $model = CollectionProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            CollectionProposal::COLUMN_ACTION => CollectionProposalAction::Create,
            CollectionProposal::COLUMN_COLLECTION_ID => null,
            CollectionProposal::COLUMN_NAME_FA => 'مراقبت پوست در زمستان',
            CollectionProposal::COLUMN_NAME_EN => 'Winter Skin Care',
            CollectionProposal::COLUMN_SLUG => 'winter-skin-care',
            CollectionProposal::COLUMN_DESCRIPTION => null,
            CollectionProposal::COLUMN_IS_ACTIVE => false,
            CollectionProposal::COLUMN_PRODUCT_IDS => fn (): array => [Product::factory()->active()->withVariants()->create()->getId()],
            CollectionProposal::COLUMN_RATIONALE => 'تقاضای فصلی زمستان.',
            CollectionProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
            CollectionProposal::COLUMN_PROPOSED_BY => 'agent:test',
        ];
    }
}
