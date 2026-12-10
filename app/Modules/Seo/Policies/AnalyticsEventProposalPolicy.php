<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\AnalyticsEventProposal;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * GA4 event proposals staged by the agent (hutana-analytics-events): no role is granted them, so only super_admin
 * (through Shield) sees them. Nobody creates, edits or deletes them in the admin; the agent stages them through the
 * MCP server. Changing a status needs Approve:AnalyticsEventProposal (ChangeAnalyticsEventProposalStatus).
 */
final class AnalyticsEventProposalPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:AnalyticsEventProposal');
    }

    public function view(Authorizable $admin, AnalyticsEventProposal $record): bool
    {
        return $admin->can('View:AnalyticsEventProposal');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, AnalyticsEventProposal $record): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, AnalyticsEventProposal $record): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
