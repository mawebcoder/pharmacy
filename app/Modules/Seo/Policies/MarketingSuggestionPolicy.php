<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\MarketingSuggestion;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Marketing records saved by the agent (hutana-marketing-analysis): no role is granted them, so only super_admin
 * (through Shield) sees them. Nobody creates or edits them in the admin; the agent saves them through the MCP server.
 * Changing a status needs Approve:MarketingSuggestion (ChangeMarketingSuggestionStatus); deleting one in «پیشنهادها»
 * needs Delete:MarketingSuggestion (owner, 2026-12-22); there is no bulk delete (ArchTest).
 */
final class MarketingSuggestionPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:MarketingSuggestion');
    }

    public function view(Authorizable $admin, MarketingSuggestion $record): bool
    {
        return $admin->can('View:MarketingSuggestion');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, MarketingSuggestion $record): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, MarketingSuggestion $record): bool
    {
        return $admin->can('Delete:MarketingSuggestion');
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
