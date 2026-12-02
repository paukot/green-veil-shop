<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $icon
 * @property string|null $description
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'slug', 'icon', 'description', 'sort_order'])]
#[ObservedBy([StorefrontCacheObserver::class])]
class Claim extends Model implements FeedsStorefrontCache
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_claim');
    }

    /**
     * @param  Builder<Claim>  $query
     * @return Builder<Claim>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function storefrontCaches(): array
    {
        return [AppCache::taxonomies()];
    }
}
