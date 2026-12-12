<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\ProductCategoryMove;

/**
 * An admin rejects a product category move, with the reason. The site does not change; the agent sees the reason
 * through catalog_list_category_moves.
 */
final readonly class RejectProductCategoryMove
{
    /**
     * @throws SeoProposalRefused
     */
    public function __invoke(ProductCategoryMove $move, AdminUser $reviewer, ?string $note): void
    {
        if (! $reviewer->can('Approve:ProductCategoryMove')) {
            throw SeoProposalRefused::notAuthorized();
        }

        if (blank($note)) {
            throw SeoProposalRefused::rejectNoteRequired();
        }

        if (! $move->isPending()) {
            throw SeoProposalRefused::notPending();
        }

        $move->markReviewed(SeoProposalStatus::Rejected, $reviewer, trim((string) $note))->save();
    }
}
