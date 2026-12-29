<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Search\Models\SearchSynonym;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\SynonymProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SynonymProposal;
use App\Modules\Seo\Support\SeoContentRules;
use App\Modules\Shared\Support\PersianNormalizer;
use App\Modules\Shared\Support\SearchText;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stores search synonym changes proposed by the agent as pending proposals (hutana-search-synonyms,
 * search_stage_synonym_proposals): a group of phrases that mean the same (or a one-way group: the term also finds its
 * synonyms), new synonyms for the group with the same term, or a whole group to remove. Nothing in the search changes
 * until the user confirms in chat (search_apply_synonym_proposals) or an admin approves. Phrases the search already
 * treats as one («کافئین» and «کافیین», «ضد آفتاب» and «ضدآفتاب») are refused, since a synonym would add nothing. All or
 * nothing: if one item breaks a rule, nothing of the call is stored.
 */
final readonly class StageSynonymProposals
{
    public const int MAX_ITEMS = 30;

    public const int MAX_SYNONYMS = 20;

    public const int MAX_PHRASE_LENGTH = 60;

    /**
     * @param  list<array{action: string, term?: string|null, synonyms?: list<string>|null, is_one_way?: bool|null, search_synonym_id?: int|null, rationale: string}>  $items
     * @return list<SynonymProposal>
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(array $items, string $proposedBy): array
    {
        if (count($items) > self::MAX_ITEMS) {
            throw SeoProposalRefused::batchTooLarge(self::MAX_ITEMS);
        }

        $groups = SearchSynonym::query()->get();
        $rows = [];
        $seenTerms = [];
        $seenRemovals = [];

        foreach ($items as $item) {
            $row = [
                SynonymProposal::COLUMN_RATIONALE => trim($item['rationale']),
                SynonymProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
                SynonymProposal::COLUMN_PROPOSED_BY => $proposedBy,
            ];

            $rows[] = SynonymProposalAction::from($item['action']) === SynonymProposalAction::Add
                ? $row + $this->addition($item, $groups, $seenTerms)
                : $row + $this->removal((int) ($item['search_synonym_id'] ?? 0), $seenRemovals);
        }

        return DB::transaction(fn (): array => array_map(fn (array $row): SynonymProposal => SynonymProposal::query()->create($row), $rows));
    }

    /**
     * The key the search compares phrases by: normalised like product text, spaces dropped (the index also stores
     * joined words, so «ضد آفتاب» and «ضدآفتاب» find the same products).
     */
    public static function searchKey(string $phrase): string
    {
        return str_replace(' ', '', SearchText::normalize($phrase));
    }

    /**
     * @param  array{term?: string|null, synonyms?: list<string>|null, is_one_way?: bool|null}  $item
     * @param  Collection<int, SearchSynonym>  $groups
     * @param  list<string>  $seenTerms
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function addition(array $item, Collection $groups, array &$seenTerms): array
    {
        $clean = fn (?string $text): string => (string) preg_replace('/\s+/u', ' ', PersianNormalizer::letters(trim((string) $text)));
        $term = $clean($item['term'] ?? null);
        $synonyms = array_values(array_unique(array_filter(array_map($clean, $item['synonyms'] ?? []), fn (string $text): bool => $text !== '')));
        $isOneWay = (bool) ($item['is_one_way'] ?? false);

        if ($term === '' || $synonyms === []) {
            throw SeoProposalRefused::validationFailed('term', 'a group needs a term and at least one synonym.');
        }

        if (count($synonyms) > self::MAX_SYNONYMS) {
            throw SeoProposalRefused::validationFailed('synonyms', 'at most '.self::MAX_SYNONYMS.' synonyms per group.');
        }

        $keys = [];

        foreach ([$term, ...$synonyms] as $phrase) {
            if (mb_strlen($phrase) > self::MAX_PHRASE_LENGTH) {
                throw SeoProposalRefused::lengthOutOfRange("«{$phrase}»", mb_strlen($phrase), 1, self::MAX_PHRASE_LENGTH);
            }

            if (($word = SeoContentRules::claimWordIn($phrase)) !== null) {
                throw SeoProposalRefused::ymylClaim("«{$phrase}»", $word);
            }

            $key = self::searchKey($phrase);

            if ($key === '') {
                throw SeoProposalRefused::validationFailed("«{$phrase}»", 'has no searchable words (only stopwords or punctuation).');
            }

            if (isset($keys[$key])) {
                throw SeoProposalRefused::alreadyEqual([$keys[$key], $phrase], SearchText::normalize($phrase));
            }

            $keys[$key] = $phrase;
        }

        $termKey = self::searchKey($term);

        if (in_array($termKey, $seenTerms, true)) {
            throw SeoProposalRefused::duplicateValue('term', 'another item of this call');
        }

        $seenTerms[] = $termKey;
        $this->assertNoPendingAddition($termKey);

        $existing = $groups->first(fn (SearchSynonym $group): bool => self::searchKey($group->getTerm()) === $termKey);

        if ($existing instanceof SearchSynonym) {
            return $this->extension($existing, $synonyms, $isOneWay);
        }

        foreach ($groups as $group) {
            $groupKeys = array_map(self::searchKey(...), [$group->getTerm(), ...$group->getSynonyms()]);

            if (! $group->isOneWay() && array_diff(array_keys($keys), $groupKeys) === []) {
                throw SeoProposalRefused::duplicateValue('group', "synonym group #{$group->getId()} («{$group->getTerm()}»), which already holds all these phrases");
            }
        }

        return [
            SynonymProposal::COLUMN_ACTION => SynonymProposalAction::Add,
            SynonymProposal::COLUMN_TERM => $term,
            SynonymProposal::COLUMN_SYNONYMS => $synonyms,
            SynonymProposal::COLUMN_IS_ONE_WAY => $isOneWay,
        ];
    }

    /**
     * New synonyms for the live group with the same term; the ones it already has are left out.
     *
     * @param  list<string>  $synonyms
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function extension(SearchSynonym $group, array $synonyms, bool $isOneWay): array
    {
        if ($group->isOneWay() !== $isOneWay) {
            throw SeoProposalRefused::validationFailed('is_one_way', "synonym group #{$group->getId()} («{$group->getTerm()}») is ".($group->isOneWay() ? 'one-way' : 'mutual').'; propose new synonyms in the same direction, or remove the group first.');
        }

        $present = array_map(self::searchKey(...), [$group->getTerm(), ...$group->getSynonyms()]);
        $new = array_values(array_filter($synonyms, fn (string $synonym): bool => ! in_array(self::searchKey($synonym), $present, true)));

        if ($new === []) {
            throw SeoProposalRefused::noChange("synonym group #{$group->getId()} («{$group->getTerm()}»)");
        }

        return [
            SynonymProposal::COLUMN_ACTION => SynonymProposalAction::Add,
            SynonymProposal::COLUMN_SEARCH_SYNONYM_ID => $group->getId(),
            SynonymProposal::COLUMN_TERM => $group->getTerm(),
            SynonymProposal::COLUMN_SYNONYMS => $new,
            SynonymProposal::COLUMN_IS_ONE_WAY => $isOneWay,
        ];
    }

    /**
     * @param  list<int>  $seenRemovals
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function removal(int $searchSynonymId, array &$seenRemovals): array
    {
        $group = SearchSynonym::query()->find($searchSynonymId);

        if (! $group instanceof SearchSynonym) {
            throw SeoProposalRefused::notFound('synonym group', $searchSynonymId);
        }

        $pending = SynonymProposal::query()
            ->where(SynonymProposal::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->where(SynonymProposal::COLUMN_ACTION, SynonymProposalAction::Remove)
            ->where(SynonymProposal::COLUMN_SEARCH_SYNONYM_ID, $searchSynonymId)
            ->value(SynonymProposal::COLUMN_ID);

        if ($pending !== null) {
            throw SeoProposalRefused::pendingExists("synonym group #{$searchSynonymId}", (int) $pending);
        }

        if (in_array($searchSynonymId, $seenRemovals, true)) {
            throw SeoProposalRefused::duplicateValue('search_synonym_id', 'another item of this call');
        }

        $seenRemovals[] = $searchSynonymId;

        return [
            SynonymProposal::COLUMN_ACTION => SynonymProposalAction::Remove,
            SynonymProposal::COLUMN_SEARCH_SYNONYM_ID => $group->getId(),
            SynonymProposal::COLUMN_TERM => $group->getTerm(),
            SynonymProposal::COLUMN_SYNONYMS => $group->getSynonyms(),
            SynonymProposal::COLUMN_IS_ONE_WAY => $group->isOneWay(),
        ];
    }

    /**
     * @throws SeoProposalRefused
     */
    private function assertNoPendingAddition(string $termKey): void
    {
        $pending = SynonymProposal::query()
            ->where(SynonymProposal::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->where(SynonymProposal::COLUMN_ACTION, SynonymProposalAction::Add)
            ->get([SynonymProposal::COLUMN_ID, SynonymProposal::COLUMN_CHANGE])
            ->first(fn (SynonymProposal $proposal): bool => self::searchKey($proposal->getTerm()) === $termKey);

        if ($pending instanceof SynonymProposal) {
            throw SeoProposalRefused::pendingExists('term', $pending->getId());
        }
    }
}
