<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\TagProposal;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Tag proposals (hutana-seo-mcp): no role is granted them, so only super_admin (through Shield) sees and
 * reviews them. Approving and rejecting need Approve:TagProposal; nobody creates, edits or deletes a proposal in
 * the admin (the agent proposes through the MCP server).
 */
final class TagProposalPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:TagProposal');
    }

    public function view(Authorizable $admin, TagProposal $proposal): bool
    {
        return $admin->can('View:TagProposal');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, TagProposal $proposal): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, TagProposal $proposal): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
