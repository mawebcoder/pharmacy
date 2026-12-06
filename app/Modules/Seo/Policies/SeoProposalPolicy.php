<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\SeoProposal;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * SEO proposals (hutana-seo-mcp): no role is granted them, so only super_admin (through Shield) sees and reviews them.
 * Approving and rejecting need Approve:SeoProposal; nobody creates, edits or deletes a proposal in the admin (the
 * agent proposes through the MCP server).
 */
final class SeoProposalPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:SeoProposal');
    }

    public function view(Authorizable $admin, SeoProposal $proposal): bool
    {
        return $admin->can('View:SeoProposal');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, SeoProposal $proposal): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, SeoProposal $proposal): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
