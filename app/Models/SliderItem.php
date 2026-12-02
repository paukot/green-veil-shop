<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use App\Services\Images\Contracts\ImageVariantOwner;
use App\Traits\HasImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\SliderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $image
 * @property string|null $url
 * @property bool $url_opens_in_new_tab
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property string|null $title
 * @property string|null $subtitle
 * @property string|null $alt_text
 * @property string|null $button_label
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'image', 'url', 'url_opens_in_new_tab', 'is_active', 'sort_order',
    'starts_at', 'ends_at', 'title', 'subtitle', 'alt_text', 'button_label',
])]
#[ObservedBy([StorefrontCacheObserver::class])]
class SliderItem extends Model implements FeedsStorefrontCache, ImageVariantOwner
{
    /** @use HasFactory<SliderItemFactory> */
    use HasFactory, HasImageVariants, SoftDeletes;

    /** @var array<string, string> */
    protected array $imageVariants = ['image' => 'slider'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'url_opens_in_new_tab' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /**
     * Return slider items visible right now.
     *
     * @param  Builder<SliderItem>  $query
     * @return Builder<SliderItem>
     */
    #[Scope]
    protected function visible(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('sort_order');
    }

    public function storefrontCaches(): array
    {
        return [AppCache::home()];
    }
}
