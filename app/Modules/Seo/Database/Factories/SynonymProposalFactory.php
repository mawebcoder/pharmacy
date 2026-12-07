<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Search\Models\SearchSynonym;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\SynonymProposalAction;
use App\Modules\Seo\Models\SynonymProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending proposal for a new mutual synonym group.
 *
 * @extends Factory<SynonymProposal>
 */
final class SynonymProposalFactory extends Factory
{
    protected $model = SynonymProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            SynonymProposal::COLUMN_ACTION => SynonymProposalAction::Add,
            SynonymProposal::COLUMN_SEARCH_SYNONYM_ID => null,
            SynonymProposal::COLUMN_TERM => 'سرم',
            SynonymProposal::COLUMN_SYNONYMS => ['serum'],
            SynonymProposal::COLUMN_IS_ONE_WAY => false,
            SynonymProposal::COLUMN_RATIONALE => 'نام فارسی و انگلیسی یک نوع محصول.',
            SynonymProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
            SynonymProposal::COLUMN_PROPOSED_BY => 'agent:test',
        ];
    }

    /**
     * Removes the given group.
     */
    public function removing(SearchSynonym $synonym): static
    {
        return $this->state([
            SynonymProposal::COLUMN_ACTION => SynonymProposalAction::Remove,
            SynonymProposal::COLUMN_SEARCH_SYNONYM_ID => $synonym->getId(),
            SynonymProposal::COLUMN_TERM => $synonym->getTerm(),
            SynonymProposal::COLUMN_SYNONYMS => $synonym->getSynonyms(),
            SynonymProposal::COLUMN_IS_ONE_WAY => $synonym->isOneWay(),
        ]);
    }
}
