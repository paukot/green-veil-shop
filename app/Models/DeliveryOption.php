<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\CacheKey;
use App\Enums\CacheTag;
use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\DeliveryOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property int $price_cents
 * @property int|null $free_threshold_cents
 * @property-read Money $price
 * @property-read Money|null $free_threshold
 * @property int|null $estimated_days_min
 * @property int|null $estimated_days_max
 * @property bool $is_active
 * @property int $sort_order
 * @property string $name
 * @property string|null $description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'code', 'price_cents', 'free_threshold_cents', 'estimated_days_min',
    'estimated_days_max', 'is_active', 'sort_order', 'name', 'description',
])]
#[ObservedBy([StorefrontCacheObserver::class])]
class DeliveryOption extends Model implements FeedsStorefrontCache
{
    /** @use HasFactory<DeliveryOptionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'free_threshold_cents' => 'integer',
            'price' => MoneyCast::class.':price_cents',
            'free_threshold' => MoneyCast::class.':free_threshold_cents',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<DeliveryOption>  $query
     * @return Builder<DeliveryOption>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<DeliveryOption>  $query
     * @return Builder<DeliveryOption>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return Collection<int, self>
     */
    public static function getActiveOptions(): Collection
    {
        /** @var list<array<string, mixed>> $raw */
        $raw = AppCache::remember(CacheKey::DeliveryOptionsActive, function (): array {
            return self::query()->active()->ordered()->get()->toArray();
        }, [CacheTag::Shipping]);

        return self::hydrate($raw);
    }

    /** Delivery label including estimated days. */
    public function estimatedDeliveryLabel(): string
    {
        if ($this->estimated_days_min && $this->estimated_days_max) {
            return "{$this->estimated_days_min}–{$this->estimated_days_max} days";
        }

        if ($this->estimated_days_min) {
            return "from {$this->estimated_days_min} days";
        }

        return '';
    }

    public function isFreeFor(Money $subtotal): bool
    {
        return $this->free_threshold_cents !== null
            && $subtotal->cents >= $this->free_threshold_cents;
    }

    /** What this option costs for a bag with the given subtotal. */
    public function costFor(Money $subtotal): Money
    {
        return $this->isFreeFor($subtotal) ? Money::zero($subtotal->currency) : $this->price;
    }

    public function storefrontCaches(): array
    {
        return [AppCache::shipping()];
    }
}
