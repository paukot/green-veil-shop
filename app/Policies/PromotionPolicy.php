<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Promotion;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class PromotionPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any promotions.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_promotion', 'shop');
    }

    /**
     * Determine whether the user can view the specific promotion.
     */
    public function view(User|AdminUser $user, Promotion $promotion): bool
    {
        return $this->allowsAdmin($user, 'view_promotion', 'shop');
    }

    /**
     * Determine whether the user can create promotions.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_promotion', 'shop');
    }

    /**
     * Determine whether the user can update the promotion.
     */
    public function update(User|AdminUser $user, Promotion $promotion): bool
    {
        return $this->allowsAdmin($user, 'update_promotion', 'shop');
    }

    /**
     * Determine whether the user can delete the promotion.
     */
    public function delete(User|AdminUser $user, Promotion $promotion): bool
    {
        return $this->allowsAdmin($user, 'delete_promotion', 'shop');
    }
}
