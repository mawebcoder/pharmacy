<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\GtmChangeKind;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleTagManager;
use App\Modules\Seo\Models\GtmChangeProposal;
use App\Modules\Seo\Models\GtmChangeProposalChange;

/**
 * Creates confirmed Google Tag Manager changes in the workspace (gtm_apply_changes, or «اعمال در GTM» in the panel):
 * built-in variables, variables, triggers, then tags, each tag's triggers resolved from their names (built in, applied
 * here, or already in the workspace). Each created entity's GTM id is kept and the proposal marked applied, with the
 * history logged. Only through the MCP server after the user's yes in chat, or by an admin with
 * Approve:GtmChangeProposal. It stops at the first change GTM refuses; the ones before it stay applied, the rest keep
 * their status. It never publishes: PublishGtmWorkspace does, after its own confirmation.
 */
final readonly class ApplyGtmChanges
{
    public const int MAX_ITEMS = 40;

    public function __construct(private GoogleTagManager $tagManager) {}

    /**
     * @param  list<int>  $proposalIds
     * @return array{applied: list<GtmChangeProposal>, failed: array{proposal_id: int, code: string, message: string}|null}
     *
     * @throws MarketingRecordRefused
     */
    public function __invoke(array $proposalIds, string $note, string $actor, ?AdminUser $admin = null, bool $userConfirmed = false): array
    {
        $proposalIds = array_values(array_unique($proposalIds));

        if (count($proposalIds) > self::MAX_ITEMS) {
            throw MarketingRecordRefused::batchTooLarge(count($proposalIds), self::MAX_ITEMS);
        }

        if ($admin !== null && ! $admin->can(ChangeGtmChangeStatus::PERMISSION)) {
            throw MarketingRecordRefused::notAuthorized(ChangeGtmChangeStatus::PERMISSION);
        }

        if ($admin === null && ! $userConfirmed) {
            throw MarketingRecordRefused::confirmationRequired('applied');
        }

        $proposals = GtmChangeProposal::query()->whereKey($proposalIds)->get()->keyBy(GtmChangeProposal::COLUMN_ID);

        foreach ($proposalIds as $id) {
            $proposal = $proposals->get($id) ?? throw MarketingRecordRefused::notFound('GTM change', $id);

            if (! in_array($proposal->getStatus(), [MarketingSuggestionStatus::Proposed, MarketingSuggestionStatus::Approved, MarketingSuggestionStatus::Applied], true)) {
                throw MarketingRecordRefused::invalidTransition($id, $proposal->getStatus()->value, MarketingSuggestionStatus::Applied->value, 'GTM change');
            }
        }

        $ordered = $proposals->sortBy(fn (GtmChangeProposal $proposal): string => $proposal->getKind()->applyOrder().'-'.str_pad((string) $proposal->getId(), 10, '0', STR_PAD_LEFT))->values();
        $triggerIds = null;
        $createdTriggerIds = [];
        $applied = [];

        foreach ($ordered as $proposal) {
            if ($proposal->getStatus() === MarketingSuggestionStatus::Applied) {
                continue;
            }

            try {
                $resource = $proposal->getResource();

                if ($proposal->getKind() === GtmChangeKind::Tag) {
                    $triggerIds ??= $this->knownTriggerIds();
                    $resolvable = [...$triggerIds, ...$createdTriggerIds];
                    $resource['firingTriggerId'] = array_map(
                        fn (string $name): string => $resolvable[$name] ?? throw new SeoProposalRefused('gtm_failed', "The trigger «{$name}» of «{$proposal->getName()}» is not in the workspace; apply it first."),
                        $proposal->getFiringTriggers(),
                    );
                }

                $gtmId = $this->tagManager->create($proposal->getKind(), $proposal->getName(), $resource);
            } catch (SeoProposalRefused $refused) {
                return ['applied' => $applied, 'failed' => ['proposal_id' => $proposal->getId(), 'code' => $refused->reason, 'message' => $refused->getMessage()]];
            }

            if ($proposal->getKind() === GtmChangeKind::Trigger) {
                $createdTriggerIds[$proposal->getName()] = $gtmId;
            }

            $this->markApplied($proposal, $gtmId, $note, $actor, $admin, $userConfirmed);
            $applied[] = $proposal;
        }

        return ['applied' => $applied, 'failed' => null];
    }

    /**
     * Trigger names to GTM ids: the built-in ones, then the workspace's own.
     *
     * @return array<string, string>
     *
     * @throws SeoProposalRefused
     */
    private function knownTriggerIds(): array
    {
        $ids = GoogleTagManager::BUILT_IN_TRIGGERS;

        foreach ($this->tagManager->container()['triggers'] as $trigger) {
            $ids[(string) ($trigger['name'] ?? '')] = (string) ($trigger['triggerId'] ?? '');
        }

        return $ids;
    }

    private function markApplied(GtmChangeProposal $proposal, string $gtmId, string $note, string $actor, ?AdminUser $admin, bool $userConfirmed): void
    {
        $steps = $proposal->getStatus() === MarketingSuggestionStatus::Proposed
            ? [MarketingSuggestionStatus::Approved, MarketingSuggestionStatus::Applied]
            : [MarketingSuggestionStatus::Applied];

        foreach ($steps as $next) {
            $previous = $proposal->getStatus();
            $proposal->setStatus($next)->setStatusNote($note)->setStatusChangedAt(now());

            GtmChangeProposalChange::query()->create([
                GtmChangeProposalChange::COLUMN_GTM_CHANGE_PROPOSAL_ID => $proposal->getId(),
                GtmChangeProposalChange::COLUMN_FROM_STATUS => $previous,
                GtmChangeProposalChange::COLUMN_TO_STATUS => $next,
                GtmChangeProposalChange::COLUMN_ACTOR => $admin === null ? $actor : 'admin:'.$admin->getKey(),
                GtmChangeProposalChange::COLUMN_ADMIN_USER_ID => $admin?->getKey(),
                GtmChangeProposalChange::COLUMN_USER_CONFIRMED => $admin === null && $userConfirmed,
                GtmChangeProposalChange::COLUMN_NOTE => $next === MarketingSuggestionStatus::Applied ? $note.' (GTM id '.$gtmId.')' : $note,
            ]);
        }

        $proposal->setGtmId($gtmId)->save();
    }
}
