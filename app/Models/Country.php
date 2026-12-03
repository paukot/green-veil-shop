<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CacheKey;
use App\Observers\StorefrontCacheObserver;
use App\Services\Cache\StorefrontCache;
use Carbon\CarbonImmutable;
use Database\Factories\CountryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $is_active
 * @property bool $is_shipping_available
 * @property int $vat_rate_bps
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[ObservedBy([StorefrontCacheObserver::class])]
#[Fillable([
    'code',
    'name',
    'is_active',
    'is_shipping_available',
    'vat_rate_bps',
    'sort_order',
])]
class Country extends Model
{
    /** @use HasFactory<CountryFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_shipping_available' => 'boolean',
            'vat_rate_bps' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Country>  $query
     * @return Builder<Country>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Country>  $query
     * @return Builder<Country>
     */
    #[Scope]
    protected function shippingAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_shipping_available', true);
    }

    /**
     * @param  Builder<Country>  $query
     * @return Builder<Country>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Returns an associative array of [code => name] for active countries.
     *
     * @return array<string, string>
     */
    public static function getOptionList(): array
    {
        // once(): a product listing looks up a country name per product, and the storefront
        // cache is off outside production, so it would otherwise query on every call.
        /** @var array<string, string> */
        return once(fn (): array => StorefrontCache::remember(CacheKey::CountriesOptions, function (): array {
            return static::query()
                ->active()
                ->ordered()
                ->pluck('name', 'code')
                ->all();
        }));
    }

    /**
     * Returns a list of available shipping countries as select options [{value, label}].
     *
     * @return list<array{value: string, label: string}>
     */
    public static function getShippingOptions(): array
    {
        /** @var list<array{value: string, label: string}> */
        return StorefrontCache::remember(CacheKey::CountriesShipping, function (): array {
            return static::query()
                ->shippingAvailable()
                ->ordered()
                ->get(['code', 'name'])
                ->map(fn (self $country): array => [
                    'value' => $country->code,
                    'label' => $country->name,
                ])
                ->values()
                ->all();
        });
    }

    /**
     * VAT rates by country code, in basis points.
     *
     * @return array<string, int>
     */
    public static function vatRates(): array
    {
        /** @var array<string, int> */
        return once(fn (): array => StorefrontCache::remember(
            CacheKey::CountriesVatRates,
            fn (): array => static::query()->pluck('vat_rate_bps', 'code')->map(fn (mixed $rate): int => (int) $rate)->all(),
        ));
    }

    /**
     * The VAT rate for a destination. An unknown or missing country falls back to the shop's
     * home country, which is also what shoppers see before they enter an address.
     */
    public static function vatRateFor(?string $code): int
    {
        $rates = static::vatRates();
        $code = strtoupper((string) $code);

        return $rates[$code] ?? $rates[strtoupper((string) config('shop.home_country'))] ?? 0;
    }

    /**
     * Resolves the country display name by ISO 2-letter code.
     */
    public static function getNameByCode(?string $code): ?string
    {
        if (! $code) {
            return null;
        }

        $options = static::getOptionList();

        return $options[strtoupper($code)] ?? strtoupper($code);
    }
}
