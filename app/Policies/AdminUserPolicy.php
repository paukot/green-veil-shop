<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;
use Illuminate\Database\Eloquent\Builder;

class AdminUserPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any admin users.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_admin_user', 'system');
    }

    /**
     * Determine whether the user can view the specific admin user.
     */
    public function view(User|AdminUser $user, AdminUser $adminUser): bool
    {
        return $this->allowsAdmin($user, 'view_admin_user', 'system');
    }

    /**
     * Determine whether the user can create admin users.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_admin_user', 'system');
    }

    /**
     * Determine whether the user can update the admin user.
     */
    public function update(User|AdminUser $user, AdminUser $adminUser): bool
    {
        return $this->allowsAdmin($user, 'update_admin_user', 'system');
    }

    /**
     * Determine whether the user can delete the admin user.
     * Prevents self-deletion and removing the last active super admin.
     */
    public function delete(User|AdminUser $user, AdminUser $adminUser): bool
    {
        if ($user instanceof AdminUser && $user->id === $adminUser->id) {
            return false;
        }

        if ($adminUser->isSuperAdmin()) {
            $count = AdminUser::query()
                ->where('is_active', true)
                ->whereHas('adminRole', fn (Builder $q) => $q->where('slug', 'admin'))
                ->count();

            if ($count <= 1) {
                return false;
            }
        }

        return $this->allowsAdmin($user, 'delete_admin_user', 'system');
    }
}
