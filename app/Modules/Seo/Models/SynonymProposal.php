<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Search\Models\SearchSynonym;
use App\Modules\Seo\Database\Factories\SynonymProposalFactory;
use App\Modules\Seo\Enums\StagedChangeKind;
use App\Modules\Seo\Enums\SynonymProposalAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A search synonym change proposed by the SEO MCP agent (hutana-search-synonyms): a new group, new synonyms for the
 * group with the same term (search_synonym_id set), or a group to remove (its term and synonyms kept as they were when
 * proposed). It changes the search when the user confirms it in chat (search_apply_synonym_proposals) or an admin
 * approves it in «پیشنهادها» (both run ApplySynonymProposal); an admin can also reject it.
 * A row of marketing_suggestions since the merge (owner, 2026-12-29), shown on «پیشنهادها»; the group is in the
 * change column.
 */
final class SynonymProposal extends StagedChange
{
    /** @use HasFactory<SynonymProposalFactory> */
    use HasFactory;

    public const string COLUMN_ACTION = 'change->action';

    public const string COLUMN_SEARCH_SYNONYM_ID = 'change->search_synonym_id';

    public const string COLUMN_TERM = 'change->term';

    public const string COLUMN_SYNONYMS = 'change->synonyms';

    public const string COLUMN_IS_ONE_WAY = 'change->is_one_way';

    public function getAction(): SynonymProposalAction
    {
        return $this->getAttribute(self::COLUMN_ACTION);
    }

    public function getSearchSynonymId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_SEARCH_SYNONYM_ID);

        return $value === null ? null : (int) $value;
    }

    public function setSearchSynonymId(?int $searchSynonymId): static
    {
        return $this->setAttribute(self::COLUMN_SEARCH_SYNONYM_ID, $searchSynonymId);
    }

    public function getTerm(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TERM);
    }

    /**
     * @return list<string>
     */
    public function getSynonyms(): array
    {
        return array_values(array_map(strval(...), $this->getAttribute(self::COLUMN_SYNONYMS) ?? []));
    }

    public function isOneWay(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_ONE_WAY);
    }

    /**
     * @return BelongsTo<SearchSynonym, $this>
     */
    public function searchSynonym(): BelongsTo
    {
        return $this->belongsTo(SearchSynonym::class, self::COLUMN_SEARCH_SYNONYM_ID);
    }

    public function getSearchSynonym(): ?SearchSynonym
    {
        return $this->searchSynonym()->first();
    }

    public static function kind(): StagedChangeKind
    {
        return StagedChangeKind::Synonym;
    }

    protected function changeTitle(): string
    {
        return $this->getAction()->label().' مترادف: '.$this->getTerm();
    }

    protected function changeSummary(): string
    {
        return $this->getTerm().' ↔ '.implode('، ', $this->getSynonyms()).($this->isOneWay() ? ' (یک‌طرفه)' : '');
    }

    /**
     * @return array<string, string>
     */
    protected function changeCasts(): array
    {
        return [
            self::COLUMN_ACTION => SynonymProposalAction::class,
            self::COLUMN_SEARCH_SYNONYM_ID => 'integer',
            self::COLUMN_SYNONYMS => 'array',
            self::COLUMN_IS_ONE_WAY => 'boolean',
        ];
    }
}
