<?php

declare(strict_types=1);

namespace App\Modules\Content\Policies;

use App\Modules\Content\Models\WaitlistEntry;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * The waiting list (owner, 2026-12-12): read only in the admin; people join from the storefront.
 */
final class WaitlistEntryPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:WaitlistEntry');
    }

    public function view(Authorizable $admin, WaitlistEntry $entry): bool
    {
        return $admin->can('View:WaitlistEntry');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, WaitlistEntry $entry): bool
    {
        return false;
    }

    public function delete(Authorizable $admin, WaitlistEntry $entry): bool
    {
        return false;
    }
}
