<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Actions\AddProductsToCollection;
use App\Modules\Catalog\Actions\SaveCollection;
use App\Modules\Catalog\Data\CollectionData;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\CollectionProposalAction;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\CollectionProposal;
use App\Modules\Seo\Models\SeoChange;
use Illuminate\Support\Facades\DB;

/**
 * Makes a pending collection proposal live (hutana-seo-mcp): an admin approving it in «پیشنهادهای کالکشن», or, with
 * no admin, the user having confirmed it in chat (catalog_apply_collection_proposals). A new collection is created
 * through the admin's own SaveCollection and filled through AddProductsToCollection (which refreshes the products'
 * search documents); for an existing collection the products are added to its end. Products no longer for sale are
 * left out. If the name or slug was taken, or the collection deleted, since the proposal was made, nothing changes and
 * the proposal turns stale.
 */
final readonly class ApplyCollectionProposal
{
    public function __construct(
        private SaveCollection $saveCollection,
        private AddProductsToCollection $addProducts,
    ) {}

    /**
     * @param  AdminUser|null  $approver  null when the user confirmed in chat
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(CollectionProposal $proposal, ?AdminUser $approver, ?string $note = null): SeoProposalStatus
    {
        if ($approver !== null && ! $approver->can('Approve:CollectionProposal')) {
            throw SeoProposalRefused::notAuthorized();
        }

        $note = filled($note) ? trim((string) $note) : ($approver === null ? SeoChange::VIA_CHAT : null);

        return DB::transaction(function () use ($proposal, $approver, $note): SeoProposalStatus {
            $proposal = CollectionProposal::query()->lockForUpdate()->findOrFail($proposal->getId());

            if (! $proposal->isPending()) {
                throw SeoProposalRefused::notPending();
            }

            $collection = $proposal->getAction() === CollectionProposalAction::Create
                ? $this->create($proposal)
                : ProductCollection::query()->lockForUpdate()->find($proposal->getCollectionId());

            if ($collection === null) {
                $proposal->markReviewed(SeoProposalStatus::Stale, $approver, $note)->save();

                return SeoProposalStatus::Stale;
            }

            $sellable = Product::query()->sellable()->whereKey($proposal->getProductIds())->pluck('id')->map(intval(...))->all();
            ($this->addProducts)($collection, array_values(array_intersect($proposal->getProductIds(), $sellable)));

            $proposal->setCollectionId($collection->getId())
                ->markReviewed(SeoProposalStatus::Applied, $approver, $note)
                ->forceFill([CollectionProposal::COLUMN_APPLIED_AT => now()])
                ->save();

            return SeoProposalStatus::Applied;
        });
    }

    /**
     * The new collection, or null when its name or slug is no longer free.
     */
    private function create(CollectionProposal $proposal): ?ProductCollection
    {
        $taken = ProductCollection::query()->withTrashed()
            ->where(fn ($query) => $query
                ->where(ProductCollection::COLUMN_SLUG, $proposal->getSlug())
                ->orWhere(ProductCollection::COLUMN_NAME_FA, $proposal->getNameFa()))
            ->exists();

        if ($taken) {
            return null;
        }

        return ($this->saveCollection)(CollectionData::fromArray([
            ProductCollection::COLUMN_NAME_FA => $proposal->getNameFa(),
            ProductCollection::COLUMN_NAME_EN => $proposal->getNameEn(),
            ProductCollection::COLUMN_SLUG => $proposal->getSlug(),
            ProductCollection::COLUMN_DESCRIPTION => $proposal->getDescription(),
            ProductCollection::COLUMN_IS_ACTIVE => (bool) $proposal->getIsActive(),
        ]));
    }
}
