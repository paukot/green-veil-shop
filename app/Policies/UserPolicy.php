<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class UserPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any customers.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_user', 'customers');
    }

    /**
     * Determine whether the user can view the specific customer.
     */
    public function view(User|AdminUser $user, User $model): bool
    {
        if ($user instanceof User) {
            return $user->id === $model->id;
        }

        return $this->allowsAdmin($user, 'view_user', 'customers');
    }

    /**
     * Determine whether the user can create customer accounts.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_user', 'customers');
    }

    /**
     * Determine whether the user can update the customer account.
     */
    public function update(User|AdminUser $user, User $model): bool
    {
        if ($user instanceof User) {
            return $user->id === $model->id;
        }

        return $this->allowsAdmin($user, 'update_user', 'customers');
    }

    /**
     * Determine whether the user can delete the customer account.
     */
    public function delete(User|AdminUser $user, User $model): bool
    {
        return $this->allowsAdmin($user, 'delete_user', 'customers');
    }
}
