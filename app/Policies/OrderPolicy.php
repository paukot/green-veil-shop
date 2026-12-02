<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

/**
 * Orders are seen from two sides: a customer may view only their own, while admins act on any
 * order their role covers.
 */
class OrderPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any orders.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_order', 'orders');
    }

    /**
     * Determine whether the user can view the specific order.
     */
    public function view(User|AdminUser $user, Order $order): bool
    {
        if ($user instanceof User) {
            return (int) $order->user_id === $user->id;
        }

        return $this->allowsAdmin($user, 'view_order', 'orders');
    }

    /**
     * Determine whether the user can create orders.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_order', 'orders');
    }

    /**
     * Determine whether the user can update the order.
     */
    public function update(User|AdminUser $user, Order $order): bool
    {
        return $this->allowsAdmin($user, 'update_order', 'orders');
    }

    /**
     * Determine whether the user can delete the order.
     */
    public function delete(User|AdminUser $user, Order $order): bool
    {
        return $this->allowsAdmin($user, 'delete_order', 'orders');
    }
}
