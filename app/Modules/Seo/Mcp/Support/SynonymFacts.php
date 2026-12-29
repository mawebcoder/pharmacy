<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Search\Models\SearchSynonym;
use App\Modules\Seo\Models\SynonymProposal;
use App\Modules\Shared\Support\SearchText;

/**
 * What the synonym tools tell the agent (hutana-search-synonyms): groups and proposals field by field, each phrase with
 * the form the search compares, so the agent sees which spellings already meet.
 */
final class SynonymFacts
{
    /**
     * @return array<string, mixed>
     */
    public static function group(SearchSynonym $synonym): array
    {
        return [
            'id' => $synonym->getId(),
            'term' => $synonym->getTerm(),
            'synonyms' => $synonym->getSynonyms(),
            'is_one_way' => $synonym->isOneWay(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function proposal(SynonymProposal $proposal): array
    {
        return [
            'proposal_id' => $proposal->getId(),
            'action' => $proposal->getAction()->value,
            'search_synonym_id' => $proposal->getSearchSynonymId(),
            'term' => $proposal->getTerm(),
            'synonyms' => $proposal->getSynonyms(),
            'is_one_way' => $proposal->isOneWay(),
            'normalized' => array_map(SearchText::normalize(...), [$proposal->getTerm(), ...$proposal->getSynonyms()]),
            'rationale' => $proposal->getRationale(),
            'status' => $proposal->getStatus()->apiName(),
            'review_note' => $proposal->getReviewNote(),
            'created_at' => $proposal->getCreatedAt()?->toIso8601String(),
        ];
    }
}
