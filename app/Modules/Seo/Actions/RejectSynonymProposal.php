<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SynonymProposal;

/**
 * An admin rejects a synonym proposal, with the reason (hutana-search-synonyms). The search does not change; the agent sees
 * the reason through search_list_synonym_proposals.
 */
final readonly class RejectSynonymProposal
{
    /**
     * @throws SeoProposalRefused
     */
    public function __invoke(SynonymProposal $proposal, AdminUser $reviewer, ?string $note): void
    {
        if (! $reviewer->can('Approve:SynonymProposal')) {
            throw SeoProposalRefused::notAuthorized();
        }

        if (blank($note)) {
            throw SeoProposalRefused::rejectNoteRequired();
        }

        if (! $proposal->isPending()) {
            throw SeoProposalRefused::notPending();
        }

        $proposal->markReviewed(SeoProposalStatus::Rejected, $reviewer, trim((string) $note))->save();
    }
}
