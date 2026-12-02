<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Brand;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class BrandPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any brands.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_brand', 'shop');
    }

    /**
     * Determine whether the user can view the specific brand.
     */
    public function view(User|AdminUser $user, Brand $brand): bool
    {
        return $this->allowsAdmin($user, 'view_brand', 'shop');
    }

    /**
     * Determine whether the user can create brands.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_brand', 'shop');
    }

    /**
     * Determine whether the user can update the brand.
     */
    public function update(User|AdminUser $user, Brand $brand): bool
    {
        return $this->allowsAdmin($user, 'update_brand', 'shop');
    }

    /**
     * Determine whether the user can delete the brand.
     */
    public function delete(User|AdminUser $user, Brand $brand): bool
    {
        return $this->allowsAdmin($user, 'delete_brand', 'shop');
    }
}
