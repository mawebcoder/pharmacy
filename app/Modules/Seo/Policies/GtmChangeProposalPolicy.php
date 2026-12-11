<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\GtmChangeProposal;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Google Tag Manager changes staged by the agent (hutana-tag-manager): no role is granted them, so only super_admin
 * (through Shield) sees them. Nobody creates, edits or deletes them in the admin. Approving, applying to GTM and
 * publishing need Approve:GtmChangeProposal (ChangeGtmChangeStatus, ApplyGtmChanges, PublishGtmWorkspace).
 */
final class GtmChangeProposalPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:GtmChangeProposal');
    }

    public function view(Authorizable $admin, GtmChangeProposal $record): bool
    {
        return $admin->can('View:GtmChangeProposal');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, GtmChangeProposal $record): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, GtmChangeProposal $record): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
