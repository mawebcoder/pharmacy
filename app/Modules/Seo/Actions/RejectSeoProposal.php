<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SeoProposal;

/**
 * An admin rejects an SEO proposal, with the reason (hutana-seo-mcp). The site does not change; the agent sees the
 * reason through seo_list_proposals and may propose new wording.
 */
final readonly class RejectSeoProposal
{
    /**
     * @throws SeoProposalRefused
     */
    public function __invoke(SeoProposal $proposal, AdminUser $reviewer, ?string $note): void
    {
        if (! $reviewer->can('Approve:SeoProposal')) {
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
