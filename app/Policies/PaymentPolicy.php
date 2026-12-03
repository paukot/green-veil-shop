<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Payment;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class PaymentPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any transactions.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_payment', 'finance');
    }

    /**
     * Determine whether the user can view the specific transaction.
     */
    public function view(User|AdminUser $user, Payment $payment): bool
    {
        return $this->allowsAdmin($user, 'view_payment', 'finance');
    }

    /**
     * Payments are recorded automatically by the payment gateway, not manually.
     */
    public function create(User|AdminUser $user): bool
    {
        return false;
    }

    public function update(User|AdminUser $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User|AdminUser $user, Payment $payment): bool
    {
        return false;
    }
}
