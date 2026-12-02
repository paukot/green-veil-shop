<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Country;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class CountryPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any countries.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_country', 'settings');
    }

    /**
     * Determine whether the user can view the country.
     */
    public function view(User|AdminUser $user, Country $country): bool
    {
        return $this->allowsAdmin($user, 'view_country', 'settings');
    }

    /**
     * Determine whether the user can create countries.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_country', 'settings');
    }

    /**
     * Determine whether the user can update the country.
     */
    public function update(User|AdminUser $user, Country $country): bool
    {
        return $this->allowsAdmin($user, 'update_country', 'settings');
    }

    /**
     * Determine whether the user can delete the country.
     */
    public function delete(User|AdminUser $user, Country $country): bool
    {
        return $this->allowsAdmin($user, 'delete_country', 'settings');
    }

    /**
     * Determine whether the user can restore the country.
     */
    public function restore(User|AdminUser $user, Country $country): bool
    {
        return $this->allowsAdmin($user, 'restore_country', 'settings');
    }

    /**
     * Determine whether the user can permanently delete the country.
     */
    public function forceDelete(User|AdminUser $user, Country $country): bool
    {
        return $this->allowsAdmin($user, 'force_delete_country', 'settings');
    }
}
