<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\MarketingAnalysis;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Marketing records saved by the agent (hutana-marketing-analysis): no role is granted them, so only super_admin
 * (through Shield) sees them. Nobody creates, edits or deletes them in the admin; the agent saves them through the
 * MCP server.
 */
final class MarketingAnalysisPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:MarketingAnalysis');
    }

    public function view(Authorizable $admin, MarketingAnalysis $record): bool
    {
        return $admin->can('View:MarketingAnalysis');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, MarketingAnalysis $record): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, MarketingAnalysis $record): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
