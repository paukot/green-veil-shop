<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class AdminRolePolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any admin roles.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_admin_role', 'system');
    }

    /**
     * Determine whether the user can view the specific admin role.
     */
    public function view(User|AdminUser $user, AdminRole $adminRole): bool
    {
        return $this->allowsAdmin($user, 'view_admin_role', 'system');
    }

    /**
     * Determine whether the user can create admin roles.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_admin_role', 'system');
    }

    /**
     * Determine whether the user can update the admin role.
     */
    public function update(User|AdminUser $user, AdminRole $adminRole): bool
    {
        return $this->allowsAdmin($user, 'update_admin_role', 'system');
    }

    /**
     * Determine whether the user can delete the admin role.
     * Protected system roles cannot be deleted.
     */
    public function delete(User|AdminUser $user, AdminRole $adminRole): bool
    {
        if ($adminRole->is_system) {
            return false;
        }

        return $this->allowsAdmin($user, 'delete_admin_role', 'system');
    }
}
