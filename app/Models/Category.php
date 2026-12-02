<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use App\Services\Images\Contracts\ImageVariantOwner;
use App\Traits\HasImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $slug
 * @property string|null $image
 * @property bool $is_active
 * @property int $sort_order
 * @property string $name
 * @property string|null $description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Category|null $parent
 */
#[Fillable(['parent_id', 'slug', 'image', 'is_active', 'sort_order', 'name', 'description'])]
#[ObservedBy([StorefrontCacheObserver::class])]
class Category extends Model implements FeedsStorefrontCache, ImageVariantOwner
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasImageVariants, SoftDeletes;

    /** @var array<string, string> */
    protected array $imageVariants = ['image' => 'category'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function storefrontCaches(): array
    {
        return [AppCache::categories()];
    }
}
