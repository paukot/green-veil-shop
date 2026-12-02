<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Category;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class CategoryPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any categories.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_category', 'shop');
    }

    /**
     * Determine whether the user can view the specific category.
     */
    public function view(User|AdminUser $user, Category $category): bool
    {
        return $this->allowsAdmin($user, 'view_category', 'shop');
    }

    /**
     * Determine whether the user can create categories.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_category', 'shop');
    }

    /**
     * Determine whether the user can update the category.
     */
    public function update(User|AdminUser $user, Category $category): bool
    {
        return $this->allowsAdmin($user, 'update_category', 'shop');
    }

    /**
     * Determine whether the user can delete the category.
     */
    public function delete(User|AdminUser $user, Category $category): bool
    {
        return $this->allowsAdmin($user, 'delete_category', 'shop');
    }
}
