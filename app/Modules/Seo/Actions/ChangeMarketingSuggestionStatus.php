<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\MarketingSuggestionEvent;
use Illuminate\Support\Facades\DB;

/**
 * Moves marketing suggestions to a new status, all or nothing, and logs each change in MarketingSuggestionEvent. It is
 * bookkeeping: nothing on the site changes. Through the MCP server (no admin) approving or marking applied needs the
 * user's yes in chat ($userConfirmed); in the panel the admin needs Approve:MarketingSuggestion. Setting the status a
 * suggestion already has changes nothing and logs nothing.
 */
final readonly class ChangeMarketingSuggestionStatus
{
    public const int MAX_ITEMS = 20;

    /**
     * @param  list<int>  $suggestionIds
     * @return list<MarketingSuggestion>
     *
     * @throws MarketingRecordRefused
     */
    public function __invoke(array $suggestionIds, MarketingSuggestionStatus $next, string $note, string $actor, ?AdminUser $admin = null, bool $userConfirmed = false): array
    {
        $suggestionIds = array_values(array_unique($suggestionIds));

        if (count($suggestionIds) > self::MAX_ITEMS) {
            throw MarketingRecordRefused::batchTooLarge(count($suggestionIds), self::MAX_ITEMS);
        }

        if ($admin !== null && ! $admin->can('Approve:MarketingSuggestion')) {
            throw MarketingRecordRefused::notAuthorized();
        }

        if ($admin === null && $next->needsConfirmation() && ! $userConfirmed) {
            throw MarketingRecordRefused::confirmationRequired($next->value);
        }

        return DB::transaction(function () use ($suggestionIds, $next, $note, $actor, $admin, $userConfirmed): array {
            $suggestions = MarketingSuggestion::query()->whereKey($suggestionIds)->lockForUpdate()->get()->keyBy(MarketingSuggestion::COLUMN_ID);

            foreach ($suggestionIds as $id) {
                $suggestion = $suggestions->get($id) ?? throw MarketingRecordRefused::notFound('suggestion', $id);

                if ($suggestion->isStagedChange()) {
                    throw MarketingRecordRefused::stagedChange($id);
                }

                if ($suggestion->getStatus() !== $next && ! $suggestion->getStatus()->canBecome($next)) {
                    throw MarketingRecordRefused::invalidTransition($id, $suggestion->getStatus()->value, $next->value);
                }
            }

            return array_map(function (int $id) use ($suggestions, $next, $note, $actor, $admin, $userConfirmed): MarketingSuggestion {
                /** @var MarketingSuggestion $suggestion */
                $suggestion = $suggestions->get($id);
                $previous = $suggestion->getStatus();

                if ($previous === $next) {
                    return $suggestion;
                }

                $suggestion->setStatus($next)->setStatusNote($note)->setStatusChangedAt(now())->save();

                MarketingSuggestionEvent::query()->create([
                    MarketingSuggestionEvent::COLUMN_MARKETING_SUGGESTION_ID => $id,
                    MarketingSuggestionEvent::COLUMN_FROM_STATUS => $previous,
                    MarketingSuggestionEvent::COLUMN_TO_STATUS => $next,
                    MarketingSuggestionEvent::COLUMN_ACTOR => $admin === null ? $actor : 'admin:'.$admin->getKey(),
                    MarketingSuggestionEvent::COLUMN_ADMIN_USER_ID => $admin?->getKey(),
                    MarketingSuggestionEvent::COLUMN_USER_CONFIRMED => $admin === null && $userConfirmed,
                    MarketingSuggestionEvent::COLUMN_NOTE => $note,
                ]);

                return $suggestion;
            }, $suggestionIds);
        });
    }
}
