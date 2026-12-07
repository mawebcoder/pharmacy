<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\SynonymProposal;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Search synonym proposals (hutana-search-synonyms): no role is granted them, so only super_admin (through Shield) sees and
 * reviews them. Approving and rejecting need Approve:SynonymProposal; nobody creates, edits or deletes a proposal in
 * the admin (the agent proposes through the MCP server).
 */
final class SynonymProposalPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:SynonymProposal');
    }

    public function view(Authorizable $admin, SynonymProposal $proposal): bool
    {
        return $admin->can('View:SynonymProposal');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, SynonymProposal $proposal): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, SynonymProposal $proposal): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
