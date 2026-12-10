<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\AnalyticsEventProposalChange;
use Illuminate\Support\Facades\DB;

/**
 * Moves analytics event proposals to a new status, all or nothing, and logs each change in
 * AnalyticsEventProposalChange. It is bookkeeping: approved events are built in the code on dev, and «applied» is set
 * once they are live. Through the MCP server (no admin) approving or marking applied needs the user's yes in chat
 * ($userConfirmed); in the panel the admin needs Approve:AnalyticsEventProposal. Setting the status a proposal already
 * has changes nothing and logs nothing.
 */
final readonly class ChangeAnalyticsEventProposalStatus
{
    public const int MAX_ITEMS = 20;

    public const string PERMISSION = 'Approve:AnalyticsEventProposal';

    /**
     * @param  list<int>  $proposalIds
     * @return list<AnalyticsEventProposal>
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
            $proposals = AnalyticsEventProposal::query()->whereKey($proposalIds)->lockForUpdate()->get()->keyBy(AnalyticsEventProposal::COLUMN_ID);

            foreach ($proposalIds as $id) {
                $proposal = $proposals->get($id) ?? throw MarketingRecordRefused::notFound('analytics event proposal', $id);

                if ($proposal->getStatus() !== $next && ! $proposal->getStatus()->canBecome($next)) {
                    throw MarketingRecordRefused::invalidTransition($id, $proposal->getStatus()->value, $next->value, 'Analytics event proposal');
                }
            }

            return array_map(function (int $id) use ($proposals, $next, $note, $actor, $admin, $userConfirmed): AnalyticsEventProposal {
                /** @var AnalyticsEventProposal $proposal */
                $proposal = $proposals->get($id);
                $previous = $proposal->getStatus();

                if ($previous === $next) {
                    return $proposal;
                }

                $proposal->setStatus($next)->setStatusNote($note)->setStatusChangedAt(now())->save();

                AnalyticsEventProposalChange::query()->create([
                    AnalyticsEventProposalChange::COLUMN_ANALYTICS_EVENT_PROPOSAL_ID => $id,
                    AnalyticsEventProposalChange::COLUMN_FROM_STATUS => $previous,
                    AnalyticsEventProposalChange::COLUMN_TO_STATUS => $next,
                    AnalyticsEventProposalChange::COLUMN_ACTOR => $admin === null ? $actor : 'admin:'.$admin->getKey(),
                    AnalyticsEventProposalChange::COLUMN_ADMIN_USER_ID => $admin?->getKey(),
                    AnalyticsEventProposalChange::COLUMN_USER_CONFIRMED => $admin === null && $userConfirmed,
                    AnalyticsEventProposalChange::COLUMN_NOTE => $note,
                ]);

                return $proposal;
            }, $proposalIds);
        });
    }
}
