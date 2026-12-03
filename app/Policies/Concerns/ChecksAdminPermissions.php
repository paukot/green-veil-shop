<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\AdminUser;
use App\Models\User;

/**
 * Back-office policies: only an active admin whose role grants the ability and covers the
 * area (orders, shop, customers, ...) may act. A storefront customer never passes.
 */
trait ChecksAdminPermissions
{
    protected function allowsAdmin(User|AdminUser $user, string $ability, string $category): bool
    {
        return $user instanceof AdminUser
            && $user->can($ability)
            && $user->hasCategoryAccess($category);
    }
}
