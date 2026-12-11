<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Events\BrandSearchFieldsChanged;
use App\Modules\Catalog\Events\CategorySearchFieldsChanged;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Events\SubcategorySearchFieldsChanged;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Makes a pending SEO proposal live (hutana-seo-mcp): an admin approving it in «پیشنهادهای سئو», or, with no admin,
 * the user having confirmed it in chat (seo_apply_proposals). The one field is written to the live record and the
 * change is logged with how it was approved. Only that column is saved; the full update Actions are not used, as they
 * rewrite every field of the record. If the live value changed since the proposal was made, nothing is written and
 * the proposal turns stale. Names, slugs and product texts are in search documents, so those are rebuilt as the admin's
 * update Actions rebuild them; a new slug redirects the old address (RecordSlugRedirects, on the model's update).
 */
final readonly class ApplySeoProposal
{
    /**
     * @param  AdminUser|null  $approver  null when the user confirmed in chat
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(SeoProposal $proposal, ?AdminUser $approver, ?string $note = null): SeoProposalStatus
    {
        if ($approver !== null && ! $approver->can('Approve:SeoProposal')) {
            throw SeoProposalRefused::notAuthorized();
        }

        $note = filled($note) ? trim((string) $note) : null;

        if ($proposal->needsYmylReview() && $note === null) {
            throw SeoProposalRefused::reviewNoteRequired();
        }

        $note ??= $approver === null ? SeoChange::VIA_CHAT : null;

        $status = DB::transaction(function () use ($proposal, $approver, $note): SeoProposalStatus {
            $proposal = SeoProposal::query()->lockForUpdate()->findOrFail($proposal->getId());

            if (! $proposal->isPending()) {
                throw SeoProposalRefused::notPending();
            }

            $type = SeoFieldAllowlist::writableType($proposal->getEntityType()->value);
            $field = $proposal->getField();
            SeoFieldAllowlist::assertField($type, $field);
            $record = SeoFieldAllowlist::find($type, $proposal->getEntityId(), lock: true);

            if (SeoFieldAllowlist::value($record, $field) !== $proposal->getBefore()) {
                $proposal->markReviewed(SeoProposalStatus::Stale, $approver, $note)->save();

                return SeoProposalStatus::Stale;
            }

            SeoFieldAllowlist::validate($type, $record->getKey(), $field, $proposal->getAfter());
            SeoFieldAllowlist::write($record, $field, $proposal->getAfter());

            if (array_diff(array_keys($record->getDirty()), [SeoFieldAllowlist::column($field)]) !== []) {
                throw new LogicException('An SEO proposal may only change its own field.');
            }

            $record->save();

            SeoChange::query()->create([
                SeoChange::COLUMN_SEO_PROPOSAL_ID => $proposal->getId(),
                SeoChange::COLUMN_ENTITY_TYPE => $type,
                SeoChange::COLUMN_ENTITY_ID => $proposal->getEntityId(),
                SeoChange::COLUMN_FIELD => $field,
                SeoChange::COLUMN_URL => $proposal->getUrl(),
                SeoChange::COLUMN_BEFORE => $proposal->getBefore(),
                SeoChange::COLUMN_AFTER => $proposal->getAfter(),
                SeoChange::COLUMN_PROPOSED_BY => $proposal->getProposedBy(),
                SeoChange::COLUMN_APPROVED_BY => $approver?->getKey(),
                SeoChange::COLUMN_APPROVED_VIA => $approver === null ? SeoChange::VIA_CHAT : SeoChange::VIA_ADMIN,
            ]);

            $proposal->markReviewed(SeoProposalStatus::Applied, $approver, $note)
                ->forceFill([SeoProposal::COLUMN_APPLIED_AT => now()])
                ->save();

            self::refreshSearch($type, $record, $field);

            return SeoProposalStatus::Applied;
        });

        return $status;
    }

    /**
     * The search documents that carry the field: a product's own texts, name and address; the name of its category,
     * subcategory or brand; a category's slug in its subcategories' addresses (as UpdateCategory, SaveSubcategory and
     * UpdateBrand do). The record's own document follows its save.
     */
    private static function refreshSearch(SeoEntityType $type, Model $record, string $field): void
    {
        $id = (int) $record->getKey();
        $isName = in_array($field, [SeoFieldAllowlist::FIELD_NAME, SeoFieldAllowlist::FIELD_NAME_EN], true);

        if ($type === SeoEntityType::Product && in_array($field, [SeoFieldAllowlist::FIELD_SHORT_DESCRIPTION, SeoFieldAllowlist::FIELD_CONTENT, SeoFieldAllowlist::FIELD_NAME, SeoFieldAllowlist::FIELD_NAME_EN, SeoFieldAllowlist::FIELD_SLUG], true)) {
            ProductsSearchFieldsChanged::dispatch([$id]);
        } elseif ($type === SeoEntityType::Category && $isName) {
            CategorySearchFieldsChanged::dispatch($id);
        } elseif ($record instanceof Category && $field === SeoFieldAllowlist::FIELD_SLUG) {
            $record->subcategories()->get()->each(fn (Subcategory $subcategory) => $subcategory->searchable());
        } elseif ($type === SeoEntityType::Subcategory && $isName) {
            SubcategorySearchFieldsChanged::dispatch($id);
        } elseif ($type === SeoEntityType::Brand && $isName) {
            BrandSearchFieldsChanged::dispatch($id);
        }
    }
}
