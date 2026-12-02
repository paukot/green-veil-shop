<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use App\Services\Cart\Cart;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\PromotionFactory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string|null $code
 * @property DiscountType $discount_type
 * @property int $discount_value Basis points for a percentage (1500 = 15 %), cents for a fixed amount.
 * @property int|null $minimum_order_cents
 * @property-read Money|null $minimum_order
 * @property int|null $usage_limit
 * @property int|null $usage_limit_per_user
 * @property int $times_used
 * @property bool $is_active
 * @property bool $applies_to_all_products
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property string $name
 * @property string|null $description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'code', 'discount_type', 'discount_value', 'minimum_order_cents',
    'usage_limit', 'usage_limit_per_user', 'times_used', 'is_active',
    'applies_to_all_products', 'starts_at', 'ends_at', 'name', 'description',
])]
#[ObservedBy([StorefrontCacheObserver::class])]
class Promotion extends Model implements FeedsStorefrontCache
{
    /** @use HasFactory<PromotionFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'discount_value' => 'integer',
            'minimum_order_cents' => 'integer',
            'minimum_order' => MoneyCast::class.':minimum_order_cents',
            'is_active' => 'boolean',
            'applies_to_all_products' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /**
     * Codes are stored upper-case and trimmed, so a lookup can use the unique index.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value === null || trim($value) === '' ? null : self::normalizeCode($value),
        );
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'promotion_product');
    }

    /** Whether this promotion is currently active and within its schedule window. */
    public function isCurrentlyActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    /**
     * Check if a customer is permitted to use this promotion.
     *
     * The per-customer limit counts orders by account and by email, so a guest cannot dodge
     * the limit by checking out signed out. A guest's email is only known at checkout.
     */
    public function canBeUsedByUser(?Authenticatable $user, ?string $customerEmail = null): bool
    {
        if (! $this->isCurrentlyActive()) {
            return false;
        }

        $customerEmail = $customerEmail !== null ? strtolower(trim($customerEmail)) : null;

        if ($this->usage_limit_per_user !== null && ($user !== null || ! empty($customerEmail))) {
            $userUsage = Order::query()
                ->where('promotion_id', $this->id)
                ->where('status', '!=', OrderStatus::Cancelled)
                ->where(function (Builder $query) use ($user, $customerEmail): void {
                    if ($user !== null) {
                        $query->orWhere('user_id', $user->getAuthIdentifier());
                    }

                    if (! empty($customerEmail)) {
                        $query->orWhere('customer_email', $customerEmail);
                    }
                })
                ->count();

            if ($userUsage >= $this->usage_limit_per_user) {
                return false;
            }
        }

        return true;
    }

    /** "15%" or "€10.00". */
    public function formattedValue(): string
    {
        return match ($this->discount_type) {
            DiscountType::Percentage => rtrim(rtrim(number_format($this->discount_value / 100, 2, '.', ''), '0'), '.').'%',
            DiscountType::FixedAmount => Money::ofCents($this->discount_value)->format(),
        };
    }

    /** Whether a bag subtotal meets this promotion's minimum order, if it has one. */
    public function meetsMinimumOrder(Money $subtotal): bool
    {
        return $this->minimum_order_cents === null || $subtotal->cents >= $this->minimum_order_cents;
    }

    /**
     * The discount on an amount: a percentage of it, or the fixed amount capped at it.
     */
    public function discountOn(Money $amount): Money
    {
        return match ($this->discount_type) {
            DiscountType::Percentage => $amount->percentage($this->discount_value),
            DiscountType::FixedAmount => Money::ofCents($this->discount_value, $amount->currency)->min($amount),
        };
    }

    /**
     * The discount this promotion gives a bag: on the whole subtotal, or only on the lines of
     * the products it targets. Zero when the bag misses the minimum order or has no such lines.
     */
    public function discountFor(Cart $cart): Money
    {
        $subtotal = $cart->subtotal();

        if (! $this->meetsMinimumOrder($subtotal)) {
            return Money::zero($subtotal->currency);
        }

        $eligibleProductIds = $this->eligibleProductIds();

        if ($eligibleProductIds === null) {
            return $this->discountOn($subtotal);
        }

        $eligibleSubtotal = $cart->subtotalForProducts($eligibleProductIds);

        return $eligibleSubtotal->isPositive() ? $this->discountOn($eligibleSubtotal) : Money::zero($subtotal->currency);
    }

    /**
     * The products the discount applies to, or null when it applies to the whole bag.
     *
     * @return list<int>|null
     */
    public function eligibleProductIds(): ?array
    {
        if ($this->applies_to_all_products) {
            return null;
        }

        /** @var list<int> */
        return array_map('intval', $this->relationLoaded('products')
            ? $this->products->modelKeys()
            : $this->products()->pluck('products.id')->all());
    }

    /** Whether any line of the bag is a product this promotion targets. */
    public function targetsAnyOf(Cart $cart): bool
    {
        if ($this->applies_to_all_products) {
            return ! $cart->isEmpty();
        }

        return $cart->subtotalForProducts($this->products->modelKeys())->isPositive();
    }

    /**
     * @param  Builder<Promotion>  $query
     * @return Builder<Promotion>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    /**
     * @param  Builder<Promotion>  $query
     * @return Builder<Promotion>
     */
    #[Scope]
    protected function byCode(Builder $query, string $code): Builder
    {
        return $query->where('code', self::normalizeCode($code));
    }

    public function storefrontCaches(): array
    {
        return [AppCache::promotions()];
    }
}
