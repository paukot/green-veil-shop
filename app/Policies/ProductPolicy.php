<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;

class ProductPolicy
{
    use ChecksAdminPermissions;

    /**
     * Determine whether the user can view any products.
     */
    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'view_any_product', 'shop');
    }

    /**
     * Determine whether the user can view the specific product.
     */
    public function view(User|AdminUser $user, Product $product): bool
    {
        return $this->allowsAdmin($user, 'view_product', 'shop');
    }

    /**
     * Determine whether the user can create products.
     */
    public function create(User|AdminUser $user): bool
    {
        return $this->allowsAdmin($user, 'create_product', 'shop');
    }

    /**
     * Determine whether the user can update the product.
     */
    public function update(User|AdminUser $user, Product $product): bool
    {
        return $this->allowsAdmin($user, 'update_product', 'shop');
    }

    /**
     * Determine whether the user can delete the product.
     */
    public function delete(User|AdminUser $user, Product $product): bool
    {
        return $this->allowsAdmin($user, 'delete_product', 'shop');
    }
}
