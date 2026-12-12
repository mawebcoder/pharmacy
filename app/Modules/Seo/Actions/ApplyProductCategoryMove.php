<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\ProductCategoryMove;
use App\Modules\Seo\Models\SeoChange;
use Illuminate\Support\Facades\DB;

/**
 * Makes a pending product category move live (owner, 2026-12-12): an admin approving it in «جابه‌جایی محصول‌ها», or,
 * with no admin, the user having confirmed it in chat (catalog_apply_category_moves). Each product gets the new main
 * subcategory and its category (products belong to subcategories, as in UpdateProduct), the new subcategory leaves its
 * extra subcategories, and the products' search documents are rebuilt. If the subcategory was deleted, a product
 * deleted, or a product's main subcategory changed since the move was staged, nothing changes and it turns stale.
 */
final readonly class ApplyProductCategoryMove
{
    /**
     * @param  AdminUser|null  $approver  null when the user confirmed in chat
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(ProductCategoryMove $move, ?AdminUser $approver, ?string $note = null): SeoProposalStatus
    {
        if ($approver !== null && ! $approver->can('Approve:ProductCategoryMove')) {
            throw SeoProposalRefused::notAuthorized();
        }

        $note = filled($note) ? trim((string) $note) : ($approver === null ? SeoChange::VIA_CHAT : null);

        $status = DB::transaction(function () use ($move, $approver, $note): SeoProposalStatus {
            $move = ProductCategoryMove::query()->lockForUpdate()->findOrFail($move->getId());

            if (! $move->isPending()) {
                throw SeoProposalRefused::notPending();
            }

            $subcategory = Subcategory::query()->find($move->getToSubcategoryId());
            $products = Product::query()->whereKey($move->getProductIds())->lockForUpdate()->get();

            if ($subcategory === null || $products->count() !== count($move->getProductIds()) || $products->contains(
                fn (Product $product): bool => $product->getPrimarySubcategoryId() !== ($move->getBeforeSubcategoryIds()[$product->getId()] ?? null),
            )) {
                $move->markReviewed(SeoProposalStatus::Stale, $approver, $note)->save();

                return SeoProposalStatus::Stale;
            }

            foreach ($products as $product) {
                $product->setPrimarySubcategoryId($subcategory->getId())->setPrimaryCategoryId($subcategory->getCategoryId())->save();
                $product->subcategories()->detach($subcategory->getId());
            }

            $move->markReviewed(SeoProposalStatus::Applied, $approver, $note)
                ->forceFill([ProductCategoryMove::COLUMN_APPLIED_AT => now()])
                ->save();

            return SeoProposalStatus::Applied;
        });

        if ($status === SeoProposalStatus::Applied) {
            ProductsSearchFieldsChanged::dispatch($move->getProductIds());
        }

        return $status;
    }
}
