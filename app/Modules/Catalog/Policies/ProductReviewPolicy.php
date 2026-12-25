<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

use App\Modules\Catalog\Models\ProductReview;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Product comments (owner, 2026-12-24): customers write them on the product page; staff read them, press «دیده شد»,
 * approve or reject them and answer them (update). Nobody creates or deletes them in the admin.
 */
final class ProductReviewPolicy
{
    public function viewAny(Authorizable $admin): bool
    {
        return $admin->can('ViewAny:ProductReview');
    }

    public function view(Authorizable $admin, ProductReview $review): bool
    {
        return $admin->can('View:ProductReview');
    }

    public function create(Authorizable $admin): bool
    {
        return false;
    }

    public function update(Authorizable $admin, ProductReview $review): bool
    {
        return $admin->can('Update:ProductReview');
    }

    public function delete(Authorizable $admin, ProductReview $review): bool
    {
        return false;
    }
}
