<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Models\GtmChangeProposal;
use App\Modules\Seo\Models\GtmChangeProposalChange;
use Illuminate\Support\Facades\DB;

/**
 * Approves or dismisses Google Tag Manager change proposals, all or nothing, and logs each change in
 * GtmChangeProposalChange. Bookkeeping only: approving sends nothing to GTM; ApplyGtmChanges does, and marks them
 * applied. Through the MCP server (no admin) approving needs the user's yes in chat ($userConfirmed); in the panel the
 * admin needs Approve:GtmChangeProposal.
 */
final readonly class ChangeGtmChangeStatus
{
    public const int MAX_ITEMS = 20;

    public const string PERMISSION = 'Approve:GtmChangeProposal';

    /**
     * @param  list<int>  $proposalIds
     * @return list<GtmChangeProposal>
     *
     * @throws MarketingRecordRefused
     */
    public function __invoke(array $proposalIds, MarketingSuggestionStatus $next, string $note, string $actor, ?AdminUser $admin = null, bool $userConfirmed = false): array
    {
        $proposalIds = array_values(array_unique($proposalIds));

        if (count($proposalIds) > self::MAX_ITEMS) {
            throw MarketingRecordRefused::batchTooLarge(count($proposalIds), self::MAX_ITEMS);
        }

        if ($admin !== null && ! $admin->can(self::PERMISSION)) {
            throw MarketingRecordRefused::notAuthorized(self::PERMISSION);
        }

        if ($admin === null && $next->needsConfirmation() && ! $userConfirmed) {
            throw MarketingRecordRefused::confirmationRequired($next->value);
        }

        return DB::transaction(function () use ($proposalIds, $next, $note, $actor, $admin, $userConfirmed): array {
            $proposals = GtmChangeProposal::query()->whereKey($proposalIds)->lockForUpdate()->get()->keyBy(GtmChangeProposal::COLUMN_ID);

            foreach ($proposalIds as $id) {
                $proposal = $proposals->get($id) ?? throw MarketingRecordRefused::notFound('GTM change', $id);

                if ($proposal->getStatus() !== $next && ! $proposal->getStatus()->canBecome($next)) {
                    throw MarketingRecordRefused::invalidTransition($id, $proposal->getStatus()->value, $next->value, 'GTM change');
                }
            }

            return array_map(function (int $id) use ($proposals, $next, $note, $actor, $admin, $userConfirmed): GtmChangeProposal {
                /** @var GtmChangeProposal $proposal */
                $proposal = $proposals->get($id);
                $previous = $proposal->getStatus();

                if ($previous === $next) {
                    return $proposal;
                }

                $proposal->setStatus($next)->setStatusNote($note)->setStatusChangedAt(now())->save();

                GtmChangeProposalChange::query()->create([
                    GtmChangeProposalChange::COLUMN_GTM_CHANGE_PROPOSAL_ID => $id,
                    GtmChangeProposalChange::COLUMN_FROM_STATUS => $previous,
                    GtmChangeProposalChange::COLUMN_TO_STATUS => $next,
                    GtmChangeProposalChange::COLUMN_ACTOR => $admin === null ? $actor : 'admin:'.$admin->getKey(),
                    GtmChangeProposalChange::COLUMN_ADMIN_USER_ID => $admin?->getKey(),
                    GtmChangeProposalChange::COLUMN_USER_CONFIRMED => $admin === null && $userConfirmed,
                    GtmChangeProposalChange::COLUMN_NOTE => $note,
                ]);

                return $proposal;
            }, $proposalIds);
        });
    }
}
