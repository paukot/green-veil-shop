<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;
use App\Services\GuestOrderSession;

/**
 * Orders are seen from three sides: a customer may view only their own, a guest only the ones
 * their browser session placed, and admins act on any order their role covers.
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
     * Determine whether the visitor can view the specific order. Without email verification an
     * email address proves nothing, so a guest order is shown only to the session that placed it.
     */
    public function view(User|AdminUser|null $user, Order $order): bool
    {
        if ($user instanceof AdminUser) {
            return $this->allowsAdmin($user, 'view_order', 'orders');
        }

        if ($order->user_id !== null) {
            return $user instanceof User && (int) $order->user_id === $user->id;
        }

        return app(GuestOrderSession::class)->placed($order);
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
