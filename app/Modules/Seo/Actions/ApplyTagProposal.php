<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Actions\AttachProductsToTag;
use App\Modules\Catalog\Actions\SaveTag;
use App\Modules\Catalog\Data\TagData;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\TagProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\TagProposal;
use Illuminate\Support\Facades\DB;

/**
 * Makes a pending tag proposal live (hutana-seo-mcp): an admin approving it in «پیشنهادهای برچسب», or, with no
 * admin, the user having confirmed it in chat (catalog_apply_tag_proposals). A new tag is created through the admin's
 * own SaveTag (which indexes it for search) at the end of the chip order, and products are attached through
 * AttachProductsToTag (which refreshes their search documents). Products no longer for sale are left out. If the name
 * or slug was taken, or the tag deleted, since the proposal was made, nothing changes and the proposal turns stale.
 */
final readonly class ApplyTagProposal
{
    public function __construct(
        private SaveTag $saveTag,
        private AttachProductsToTag $attachProducts,
    ) {}

    /**
     * @param  AdminUser|null  $approver  null when the user confirmed in chat
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(TagProposal $proposal, ?AdminUser $approver, ?string $note = null): SeoProposalStatus
    {
        if ($approver !== null && ! $approver->can('Approve:TagProposal')) {
            throw SeoProposalRefused::notAuthorized();
        }

        $note = filled($note) ? trim((string) $note) : ($approver === null ? SeoChange::VIA_CHAT : null);

        return DB::transaction(function () use ($proposal, $approver, $note): SeoProposalStatus {
            $proposal = TagProposal::query()->lockForUpdate()->findOrFail($proposal->getId());

            if (! $proposal->isPending()) {
                throw SeoProposalRefused::notPending();
            }

            $tag = $proposal->getAction() === TagProposalAction::Create
                ? $this->create($proposal)
                : Tag::query()->lockForUpdate()->find($proposal->getTagId());

            if ($tag === null) {
                $proposal->markReviewed(SeoProposalStatus::Stale, $approver, $note)->save();

                return SeoProposalStatus::Stale;
            }

            $sellable = Product::query()->sellable()->whereKey($proposal->getProductIds())->pluck('id')->map(intval(...))->all();
            ($this->attachProducts)($tag, array_values(array_intersect($proposal->getProductIds(), $sellable)));

            $proposal->setTagId($tag->getId())
                ->markReviewed(SeoProposalStatus::Applied, $approver, $note)
                ->forceFill([TagProposal::COLUMN_APPLIED_AT => now()])
                ->save();

            return SeoProposalStatus::Applied;
        });
    }

    /**
     * The new tag, or null when its name or slug is no longer free.
     */
    private function create(TagProposal $proposal): ?Tag
    {
        $taken = Tag::query()->withTrashed()
            ->where(fn ($query) => $query
                ->where(Tag::COLUMN_SLUG, $proposal->getSlug())
                ->orWhere(Tag::COLUMN_NAME_FA, $proposal->getNameFa()))
            ->exists();

        if ($taken) {
            return null;
        }

        return ($this->saveTag)(TagData::fromArray([
            Tag::COLUMN_NAME_FA => $proposal->getNameFa(),
            Tag::COLUMN_NAME_EN => $proposal->getNameEn(),
            Tag::COLUMN_SLUG => $proposal->getSlug(),
            Tag::COLUMN_TYPE => $proposal->getType(),
            Tag::COLUMN_IS_FEATURED => (bool) $proposal->getIsFeatured(),
            Tag::COLUMN_SORT => (int) Tag::query()->withTrashed()->max(Tag::COLUMN_SORT) + 1,
        ]));
    }
}
