<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\AdminRoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property array<string> $permissions
 * @property bool $is_system
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'slug', 'description', 'permissions', 'is_system'])]
class AdminRole extends Model
{
    /** @use HasFactory<AdminRoleFactory> */
    use HasFactory;

    /** The read-only role of the public demo admin account. */
    public const string DEMO_SLUG = 'demo';

    protected $table = 'admin_roles';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    /**
     * @return HasMany<AdminUser, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(AdminUser::class, 'admin_role_id');
    }

    /**
     * Check if the role grants access to a specific category: the whole category, or at least
     * one granular ability in it (a role holding only `view_any_order` still works in orders).
     */
    public function hasPermission(string $category): bool
    {
        $perms = $this->permissions ?? [];

        if (in_array('*', $perms, true) || in_array($category, $perms, true)) {
            return true;
        }

        foreach ($perms as $permission) {
            if (AdminUser::mapAbilityToCategory($permission) === $category) {
                return true;
            }
        }

        return false;
    }

    /** The public demo account's role: it looks at everything but changes almost nothing. */
    public function isDemo(): bool
    {
        return $this->slug === self::DEMO_SLUG;
    }

    /**
     * Check if the role is a Super Admin role.
     */
    public function isSuperAdmin(): bool
    {
        $perms = $this->permissions ?? [];

        return $this->slug === 'admin' || in_array('*', $perms, true);
    }
}
