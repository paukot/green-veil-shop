<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\PaymentOption;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class PaymentOptionPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any payment options.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_payment_option', 'settings');
    }

    /**
     * Determine whether the user can view the specific payment option.
     */
    public function view(User|AdminUser $user, PaymentOption $paymentOption): bool
    {
        return $this->allowsAdmin($user, 'view_payment_option', 'settings');
    }

    /**
     * Determine whether the user can create payment options.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_payment_option', 'settings');
    }

    /**
     * Determine whether the user can update the payment option.
     */
    public function update(User|AdminUser $user, PaymentOption $paymentOption): bool
    {
        return $this->allowsAdmin($user, 'update_payment_option', 'settings');
    }

    /**
     * Determine whether the user can delete the payment option.
     */
    public function delete(User|AdminUser $user, PaymentOption $paymentOption): bool
    {
        return $this->allowsAdmin($user, 'delete_payment_option', 'settings');
    }
}
