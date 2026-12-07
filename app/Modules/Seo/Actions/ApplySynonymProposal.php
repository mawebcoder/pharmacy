<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Search\Actions\DeleteSearchSynonym;
use App\Modules\Search\Actions\SaveSearchSynonym;
use App\Modules\Search\Models\SearchSynonym;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\SynonymProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SynonymProposal;
use Illuminate\Support\Facades\DB;

/**
 * Makes a pending synonym proposal live (hutana-search-synonyms): an admin approving it in «پیشنهادهای مترادف», or,
 * with no admin, the user having confirmed it in chat (search_apply_synonym_proposals). It writes through the Search
 * module's own SaveSearchSynonym and DeleteSearchSynonym, which queue SyncSearchSynonyms to send every group to the
 * Meilisearch indexes. If the group changed since the proposal was made (a new group's term now exists, a group to
 * extend or remove is gone or was edited), nothing changes and the proposal turns stale.
 */
final readonly class ApplySynonymProposal
{
    public function __construct(
        private SaveSearchSynonym $saveSynonym,
        private DeleteSearchSynonym $deleteSynonym,
    ) {}

    /**
     * @param  AdminUser|null  $approver  null when the user confirmed in chat
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(SynonymProposal $proposal, ?AdminUser $approver, ?string $note = null): SeoProposalStatus
    {
        if ($approver !== null && ! $approver->can('Approve:SynonymProposal')) {
            throw SeoProposalRefused::notAuthorized();
        }

        $note = filled($note) ? trim((string) $note) : ($approver === null ? SeoChange::VIA_CHAT : null);

        return DB::transaction(function () use ($proposal, $approver, $note): SeoProposalStatus {
            $proposal = SynonymProposal::query()->lockForUpdate()->findOrFail($proposal->getId());

            if (! $proposal->isPending()) {
                throw SeoProposalRefused::notPending();
            }

            $group = $proposal->getSearchSynonymId() === null ? null : SearchSynonym::query()->lockForUpdate()->find($proposal->getSearchSynonymId());
            $applied = match (true) {
                $proposal->getAction() === SynonymProposalAction::Remove => $this->remove($proposal, $group),
                $proposal->getSearchSynonymId() !== null => $this->extend($proposal, $group),
                default => $this->create($proposal),
            };

            if (! $applied) {
                $proposal->markReviewed(SeoProposalStatus::Stale, $approver, $note)->save();

                return SeoProposalStatus::Stale;
            }

            $proposal->markReviewed(SeoProposalStatus::Applied, $approver, $note)
                ->forceFill([SynonymProposal::COLUMN_APPLIED_AT => now()])
                ->save();

            return SeoProposalStatus::Applied;
        });
    }

    private function create(SynonymProposal $proposal): bool
    {
        $taken = SearchSynonym::query()->get([SearchSynonym::COLUMN_TERM])
            ->contains(fn (SearchSynonym $group): bool => StageSynonymProposals::searchKey($group->getTerm()) === StageSynonymProposals::searchKey($proposal->getTerm()));

        if ($taken) {
            return false;
        }

        $group = ($this->saveSynonym)($proposal->getTerm(), $proposal->getSynonyms(), isOneWay: $proposal->isOneWay());
        $proposal->setSearchSynonymId($group->getId());

        return true;
    }

    private function extend(SynonymProposal $proposal, ?SearchSynonym $group): bool
    {
        if ($group === null || $group->isOneWay() !== $proposal->isOneWay()) {
            return false;
        }

        return ($this->saveSynonym)($group->getTerm(), array_values(array_unique([...$group->getSynonyms(), ...$proposal->getSynonyms()])), $group)->exists;
    }

    private function remove(SynonymProposal $proposal, ?SearchSynonym $group): bool
    {
        if ($group === null || $group->getTerm() !== $proposal->getTerm() || $group->getSynonyms() !== $proposal->getSynonyms()) {
            return false;
        }

        ($this->deleteSynonym)($group);

        return true;
    }
}
