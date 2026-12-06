<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Makes a pending SEO proposal live (hutana-seo-mcp): an admin approving it in «پیشنهادهای سئو», or, with no admin,
 * the user having confirmed it in chat (seo_apply_proposals). The one field is written to the live record and the
 * change is logged with how it was approved. Only that column is saved; the full update Actions are not used, as they
 * rewrite every field of the record. If the live value changed since the proposal was made, nothing is written and
 * the proposal turns stale. Product texts are in the search documents, so those are rebuilt.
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

            if ($type === SeoEntityType::Product && in_array($field, [SeoFieldAllowlist::FIELD_SHORT_DESCRIPTION, SeoFieldAllowlist::FIELD_CONTENT], true)) {
                ProductsSearchFieldsChanged::dispatch([$proposal->getEntityId()]);
            }

            return SeoProposalStatus::Applied;
        });

        return $status;
    }
}
