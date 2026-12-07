<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\CollectionProposal;

/**
 * An admin rejects a collection proposal, with the reason (hutana-seo-mcp). The site does not change; the agent sees
 * the reason through catalog_list_collection_proposals.
 */
final readonly class RejectCollectionProposal
{
    /**
     * @throws SeoProposalRefused
     */
    public function __invoke(CollectionProposal $proposal, AdminUser $reviewer, ?string $note): void
    {
        if (! $reviewer->can('Approve:CollectionProposal')) {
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
