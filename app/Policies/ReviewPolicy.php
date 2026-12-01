<?php

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewEligibility;

/**
 * Moderation rights in the admin panel. Customers never act on reviews through this policy:
 * writing one is governed by {@see ReviewEligibility}.
 */
class ReviewPolicy
{
    public function viewAny(User|AdminUser $user): bool
    {
        return $user instanceof AdminUser && $user->can('view_any_review') && $user->hasCategoryAccess('shop');
    }

    public function view(User|AdminUser $user, Review $review): bool
    {
        return $user instanceof AdminUser && $user->can('view_review') && $user->hasCategoryAccess('shop');
    }

    /** Reviews come from customers on the storefront only. */
    public function create(User|AdminUser $user): bool
    {
        return false;
    }

    /** Approving and rejecting. */
    public function update(User|AdminUser $user, Review $review): bool
    {
        return $user instanceof AdminUser && $user->can('update_review') && $user->hasCategoryAccess('shop');
    }

    public function delete(User|AdminUser $user, Review $review): bool
    {
        return $user instanceof AdminUser && $user->can('delete_review') && $user->hasCategoryAccess('shop');
    }
}
