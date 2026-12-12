<?php

declare(strict_types=1);

namespace App\Modules\Seo\Policies;

use App\Modules\Seo\Models\ProductCategoryMove;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Product category moves (owner, 2026-12-12): no role is granted them, so only super_admin (through Shield) sees and
 * reviews them. Approving and rejecting need Approve:ProductCategoryMove; nobody creates, edits or deletes a move in
 * the admin (the agent proposes through the MCP server).
 */
final class ProductCategoryMovePolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:ProductCategoryMove');
    }

    public function view(Authorizable $admin, ProductCategoryMove $proposal): bool
    {
        return $admin->can('View:ProductCategoryMove');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, ProductCategoryMove $proposal): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, ProductCategoryMove $proposal): bool
    {
        return false;
    }

    public function deleteAny(Authorizable $admin): bool
    {
        return false;
    }
}
