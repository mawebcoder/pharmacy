<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\CollectionProposal;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Collection proposals (hutana-seo-mcp): no role is granted them, so only super_admin (through Shield) sees and
 * reviews them. Approving and rejecting need Approve:CollectionProposal; nobody creates, edits or deletes a proposal in
 * the admin (the agent proposes through the MCP server).
 */
final class CollectionProposalPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:CollectionProposal');
    }

    public function view(Authorizable $admin, CollectionProposal $proposal): bool
    {
        return $admin->can('View:CollectionProposal');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, CollectionProposal $proposal): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, CollectionProposal $proposal): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
