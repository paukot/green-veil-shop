<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Review;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;
use App\Services\ReviewEligibility;

/**
 * Moderation rights in the admin panel. Customers never act on reviews through this policy:
 * writing one is governed by {@see ReviewEligibility}.
 */
class ReviewPolicy
{
    use ChecksAdminPermissions;

    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_review', 'shop');
    }

    public function view(User|AdminUser $user, Review $review): bool
    {
        return $this->allowsAdmin($user, 'view_review', 'shop');
    }

    /** Reviews come from customers on the storefront only. */
    public function create(User|AdminUser $user): bool
    {
        return false;
    }

    /** Approving and rejecting. */
    public function update(User|AdminUser $user, Review $review): bool
    {
        return $this->allowsAdmin($user, 'update_review', 'shop');
    }

    public function delete(User|AdminUser $user, Review $review): bool
    {
        return $this->allowsAdmin($user, 'delete_review', 'shop');
    }
}
