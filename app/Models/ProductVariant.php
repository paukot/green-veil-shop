<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Observers\ProductVariantObserver;
use App\Services\Images\Contracts\ImageVariantOwner;
use App\Support\Money;
use App\Traits\HasImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $product_id
 * @property string $name
 * @property string $variant_type
 * @property string|null $color_hex
 * @property string $sku
 * @property string|null $barcode
 * @property int $price_cents
 * @property int|null $compare_at_price_cents
 * @property-read Money $price
 * @property-read Money|null $compare_at_price
 * @property int $stock_quantity
 * @property bool $track_inventory
 * @property bool $is_active
 * @property bool $is_default
 * @property string|null $image
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Product|null $product
 */
#[Fillable([
    'product_id',
    'name',
    'variant_type',
    'color_hex',
    'sku',
    'barcode',
    'price_cents',
    'compare_at_price_cents',
    'stock_quantity',
    'track_inventory',
    'is_active',
    'is_default',
    'image',
    'sort_order',
])]
#[ObservedBy([ProductVariantObserver::class])]
class ProductVariant extends Model implements ImageVariantOwner
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, HasImageVariants, SoftDeletes;

    /** @var array<string, string> */
    protected array $imageVariants = ['image' => 'product'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'compare_at_price_cents' => 'integer',
            'price' => MoneyCast::class.':price_cents',
            'compare_at_price' => MoneyCast::class.':compare_at_price_cents',
            'stock_quantity' => 'integer',
            'track_inventory' => 'boolean',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if the variant is currently in stock.
     */
    public function isInStock(): bool
    {
        if (! $this->track_inventory) {
            return true;
        }

        return $this->stock_quantity > 0;
    }

    /** How many units can be sold, or null when stock is not tracked. */
    public function availableQuantity(): ?int
    {
        return $this->track_inventory ? max(0, $this->stock_quantity) : null;
    }

    /** Whether the product and this variant are both on sale. */
    public function isPurchasable(): bool
    {
        return $this->is_active && $this->product !== null && $this->product->is_active;
    }

    /** The saving against the compare-at price, in whole percent, if any. */
    public function discountPercentage(): ?int
    {
        if ($this->compare_at_price_cents === null || $this->compare_at_price_cents <= $this->price_cents) {
            return null;
        }

        return (int) round((1 - $this->price_cents / $this->compare_at_price_cents) * 100);
    }
}
