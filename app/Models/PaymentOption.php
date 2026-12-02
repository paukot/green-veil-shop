<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CacheKey;
use App\Enums\CacheTag;
use App\Enums\PaymentDriver;
use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\AppCache;
use App\Services\Cache\FeedsStorefrontCache;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentOptionFactory;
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
 * @property PaymentDriver $driver
 * @property string $name
 * @property string|null $description
 * @property string|null $instructions
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'code', 'driver', 'name', 'description', 'instructions', 'is_active', 'sort_order',
])]
#[ObservedBy([StorefrontCacheObserver::class])]
class PaymentOption extends Model implements FeedsStorefrontCache
{
    /** @use HasFactory<PaymentOptionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'driver' => PaymentDriver::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<PaymentOption>  $query
     * @return Builder<PaymentOption>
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
        $raw = AppCache::remember(CacheKey::PaymentOptionsActive, function (): array {
            return self::query()->active()->ordered()->get()->toArray();
        }, [CacheTag::Settings]);

        return self::hydrate($raw);
    }

    public function storefrontCaches(): array
    {
        return [AppCache::settings()];
    }
}
