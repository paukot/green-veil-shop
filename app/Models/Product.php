<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use App\Services\Images\Contracts\ImageVariantOwner;
use App\Support\Money;
use App\Traits\HasImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $category_id
 * @property int|null $brand_id
 * @property string|null $series
 * @property string $slug
 * @property int|null $min_price_cents
 * @property-read Money|null $min_price
 * @property float|null $rating_avg
 * @property int $rating_count
 * @property float|null $volume
 * @property string $unit
 * @property int $unit_price_base_amount
 * @property string|null $classification
 * @property string $gender
 * @property string|null $age_range
 * @property string|null $formula_type
 * @property string|null $spf
 * @property array<string, string>|null $custom_characteristics
 * @property string|null $inci_list
 * @property string|null $how_to_use
 * @property string|null $warnings
 * @property string|null $manufactured_in
 * @property int|null $pao_months
 * @property string|null $responsible_person
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $sort_order
 * @property string|null $main_image
 * @property string $name
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Category|null $category
 * @property-read Brand|null $brand
 * @property-read Collection<int, ProductVariant> $variants
 * @property-read Collection<int, ProductVariant> $activeVariants
 * @property-read Collection<int, SkinType> $skinTypes
 * @property-read Collection<int, HairType> $hairTypes
 * @property-read Collection<int, Effect> $effects
 * @property-read Collection<int, Ingredient> $ingredients
 * @property-read Collection<int, Claim> $claims
 * @property-read Collection<int, Review> $reviews
 */
#[Fillable([
    'category_id',
    'brand_id',
    'series',
    'slug',
    'volume',
    'unit',
    'unit_price_base_amount',
    'classification',
    'gender',
    'age_range',
    'formula_type',
    'spf',
    'custom_characteristics',
    'inci_list',
    'how_to_use',
    'warnings',
    'manufactured_in',
    'pao_months',
    'responsible_person',
    'is_active',
    'is_featured',
    'sort_order',
    'main_image',
    'name',
    'short_description',
    'description',
    'meta_title',
    'meta_description',
])]
#[ObservedBy([StorefrontCacheObserver::class])]
class Product extends Model implements FeedsStorefrontCache, ImageVariantOwner
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasImageVariants, SoftDeletes;

    /** @var array<string, string> */
    protected array $imageVariants = ['main_image' => 'product'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_price_cents' => 'integer',
            'min_price' => MoneyCast::class.':min_price_cents',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'volume' => 'decimal:2',
            'unit_price_base_amount' => 'integer',
            'pao_months' => 'integer',
            'custom_characteristics' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /**
     * Every variant, including inactive ones (admin views).
     *
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The variants a shopper can pick and buy.
     *
     * @return HasMany<ProductVariant, $this>
     */
    public function activeVariants(): HasMany
    {
        return $this->variants()->where('is_active', true);
    }

    /** @return BelongsToMany<Promotion, $this> */
    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_product');
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return BelongsToMany<SkinType, $this> */
    public function skinTypes(): BelongsToMany
    {
        return $this->belongsToMany(SkinType::class, 'product_skin_type')->orderBy('sort_order');
    }

    /** @return BelongsToMany<HairType, $this> */
    public function hairTypes(): BelongsToMany
    {
        return $this->belongsToMany(HairType::class, 'product_hair_type')->orderBy('sort_order');
    }

    /** @return BelongsToMany<Effect, $this> */
    public function effects(): BelongsToMany
    {
        return $this->belongsToMany(Effect::class, 'product_effect')->orderBy('sort_order');
    }

    /** @return BelongsToMany<Ingredient, $this> */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'product_ingredient')->orderBy('sort_order');
    }

    /** @return BelongsToMany<Claim, $this> */
    public function claims(): BelongsToMany
    {
        return $this->belongsToMany(Claim::class, 'product_claim')->orderBy('sort_order');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    #[Scope]
    protected function featured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * The variant a shopper gets without choosing: the default one, else the first active one.
     */
    public function purchasableVariant(): ?ProductVariant
    {
        return $this->activeVariants->firstWhere('is_default', true) ?? $this->activeVariants->first();
    }

    /** The cheapest active variant, whose price listings show ("from €X" when prices differ). */
    public function cheapestVariant(): ?ProductVariant
    {
        return $this->activeVariants->sortBy('price_cents')->first();
    }

    /** Whether any active variant can be bought right now. */
    public function isInStock(): bool
    {
        return $this->activeVariants->contains(fn (ProductVariant $variant): bool => $variant->isInStock());
    }

    /** Whether the active variants differ in price, so listings say "from €X". */
    public function hasPriceRange(): bool
    {
        return $this->activeVariants->pluck('price_cents')->unique()->count() > 1;
    }

    /**
     * Recompute the cached cheapest active price used for catalogue sorting and filtering.
     */
    public function refreshMinPrice(): void
    {
        /** @var int|string|null $minPriceCents */
        $minPriceCents = $this->activeVariants()->min('price_cents');

        $this->writeCachedColumns(['min_price_cents' => $minPriceCents === null ? null : (int) $minPriceCents]);
    }

    /**
     * Recompute the cached average of approved reviews used by listings and the catalogue's
     * "top rated" sort and rating filter.
     */
    public function refreshRating(): void
    {
        $stats = $this->reviews()
            ->approved()
            ->toBase()
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as average_rating')
            ->first();

        $count = (int) ($stats->review_count ?? 0);
        $rating = [
            'rating_count' => $count,
            'rating_avg' => $stats !== null && $count > 0 ? round((float) $stats->average_rating, 2) : null,
        ];

        $this->writeCachedColumns($rating);
    }

    /**
     * Store recomputed summary columns straight to the row, without model events.
     *
     * Not through save(): this instance may be stale (loaded before another variant or review
     * changed the value), and a dirty check against stale values would silently skip the write.
     *
     * @param  array<string, mixed>  $values
     */
    private function writeCachedColumns(array $values): void
    {
        static::query()->withTrashed()->whereKey($this->getKey())->toBase()->update($values);
        $this->forceFill($values)->syncOriginalAttributes(array_keys($values));
    }

    /**
     * Price per base amount (e.g. per 100 ml), required by EU Directive 98/6/EC.
     */
    public function unitPrice(?ProductVariant $variant = null): ?Money
    {
        $variant ??= $this->purchasableVariant();
        $volume = (float) $this->volume;

        if ($variant === null || $volume <= 0) {
            return null;
        }

        $baseAmount = $this->unit_price_base_amount ?: 100;

        return Money::ofCents((int) round($variant->price_cents / $volume * $baseAmount));
    }

    /** "€30.79 / 100 ml" */
    public function formattedUnitPrice(?ProductVariant $variant = null): ?string
    {
        $unitPrice = $this->unitPrice($variant);

        if ($unitPrice === null) {
            return null;
        }

        return $unitPrice->format().' / '.($this->unit_price_base_amount ?: 100).' '.($this->unit ?: 'ml');
    }

    public function storefrontCaches(): array
    {
        return [AppCache::catalog(), AppCache::home()];
    }
}
