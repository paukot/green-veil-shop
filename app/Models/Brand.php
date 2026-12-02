<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use App\Services\Images\Contracts\ImageVariantOwner;
use App\Traits\HasImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $country_of_origin
 * @property string|null $logo_path
 * @property string|null $website_url
 * @property string|null $description
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'name',
    'slug',
    'country_of_origin',
    'logo_path',
    'website_url',
    'description',
    'is_active',
    'sort_order',
])]
#[ObservedBy([StorefrontCacheObserver::class])]
class Brand extends Model implements FeedsStorefrontCache, ImageVariantOwner
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory, HasImageVariants, SoftDeletes;

    /** @var array<string, string> */
    protected array $imageVariants = ['logo_path' => 'brand'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<Brand>  $query
     * @return Builder<Brand>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Brand>  $query
     * @return Builder<Brand>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function storefrontCaches(): array
    {
        return [AppCache::taxonomies()];
    }
}
