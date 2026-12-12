<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\MarketingSuggestionFixer;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Models\MarketingSuggestion;
use Illuminate\Support\Facades\DB;

/**
 * Gives marketing suggestions the admin responsible for them, and optionally another fixer (owner, 2026-12-12): for a
 * suggestion no skill can apply, the user picks a skill with an MCP tool for it or «manual» and the admin who does it.
 * All or nothing. Through the MCP server it needs the user's choice in chat ($userConfirmed); in the panel the admin
 * needs Approve:MarketingSuggestion. The assignee must be an active admin. Nothing on the site changes.
 */
final readonly class AssignMarketingSuggestions
{
    public const int MAX_ITEMS = 50;

    /**
     * @param  list<int>  $suggestionIds
     * @return list<MarketingSuggestion>
     *
     * @throws MarketingRecordRefused
     */
    public function __invoke(array $suggestionIds, int $assigneeId, ?MarketingSuggestionFixer $fixer = null, ?AdminUser $admin = null, bool $userConfirmed = false): array
    {
        $suggestionIds = array_values(array_unique($suggestionIds));

        if (count($suggestionIds) > self::MAX_ITEMS) {
            throw MarketingRecordRefused::batchTooLarge(count($suggestionIds), self::MAX_ITEMS);
        }

        if ($admin !== null && ! $admin->can('Approve:MarketingSuggestion')) {
            throw MarketingRecordRefused::notAuthorized();
        }

        if ($admin === null && ! $userConfirmed) {
            throw MarketingRecordRefused::confirmationRequired('an assignee');
        }

        $assignee = AdminUser::query()->find($assigneeId) ?? throw MarketingRecordRefused::notFound('admin', $assigneeId);

        if (! $assignee->isActive()) {
            throw MarketingRecordRefused::adminInactive($assigneeId);
        }

        return DB::transaction(function () use ($suggestionIds, $assignee, $fixer): array {
            $suggestions = MarketingSuggestion::query()->whereKey($suggestionIds)->lockForUpdate()->get()->keyBy(MarketingSuggestion::COLUMN_ID);

            return array_map(function (int $id) use ($suggestions, $assignee, $fixer): MarketingSuggestion {
                $suggestion = $suggestions->get($id);

                if (! $suggestion instanceof MarketingSuggestion) {
                    throw MarketingRecordRefused::notFound('suggestion', $id);
                }

                $suggestion->setAssignedAdminId($assignee->getKey());

                if ($fixer !== null) {
                    $suggestion->setFixer($fixer);
                }

                $suggestion->save();

                return $suggestion->setRelation('assignedAdmin', $assignee);
            }, $suggestionIds);
        });
    }
}
