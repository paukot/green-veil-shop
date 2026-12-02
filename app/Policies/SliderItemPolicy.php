<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\SliderItem;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class SliderItemPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any hero slider items.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_slider_item', 'marketing');
    }

    /**
     * Determine whether the user can view the specific hero slider item.
     */
    public function view(User|AdminUser $user, SliderItem $sliderItem): bool
    {
        return $this->allowsAdmin($user, 'view_slider_item', 'marketing');
    }

    /**
     * Determine whether the user can create hero slider items.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_slider_item', 'marketing');
    }

    /**
     * Determine whether the user can update the hero slider item.
     */
    public function update(User|AdminUser $user, SliderItem $sliderItem): bool
    {
        return $this->allowsAdmin($user, 'update_slider_item', 'marketing');
    }

    /**
     * Determine whether the user can delete the hero slider item.
     */
    public function delete(User|AdminUser $user, SliderItem $sliderItem): bool
    {
        return $this->allowsAdmin($user, 'delete_slider_item', 'marketing');
    }
}
