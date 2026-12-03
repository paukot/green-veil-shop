<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AdminUser;
use App\Models\User;
use App\Policies\Concerns\ChecksAdminPermissions;
use Illuminate\Database\Eloquent\Model;

/**
 * Plain back-office CRUD: each ability maps to the `{ability}_{permission}` permission in the
 * subclass's area (e.g. `update_brand` in `shop`). Storefront customers never pass.
 */
abstract class AdminResourcePolicy
{
    use ChecksAdminPermissions;

    /** The permission suffix, e.g. `brand` for `view_any_brand`. */
    protected string $permission;

    /** The admin area a role must cover, e.g. `shop`. */
    protected string $category;

    public function viewAny(User|AdminUser $user): bool
    {
        return $this->allows($user, 'view_any');
    }

    public function view(User|AdminUser $user, Model $model): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User|AdminUser $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User|AdminUser $user, Model $model): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User|AdminUser $user, Model $model): bool
    {
        return $this->allows($user, 'delete');
    }

    private function allows(User|AdminUser $user, string $ability): bool
    {
        return $this->allowsAdmin($user, "{$ability}_{$this->permission}", $this->category);
    }
}
