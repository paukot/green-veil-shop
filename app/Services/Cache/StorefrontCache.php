<?php

declare(strict_types=1);

namespace App\Services\Cache;

use App\Enums\CacheKey;
use App\Observers\StorefrontCacheObserver;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Short-lived cache for storefront data built from admin-managed rows (navigation, facets,
 * home page sections, delivery and payment options, countries).
 *
 * Every entry is stored under the current storefront version. {@see flush()} starts a new
 * version, so one admin edit makes all of them stale at once and the old entries simply
 * expire. That works the same on every cache driver, tagged or not, and there is no map of
 * which edit affects which entry to keep up to date. {@see StorefrontCacheObserver} calls it
 * whenever a storefront model changes.
 */
final class StorefrontCache
{
    /** How long an entry lives when config does not say otherwise. */
    public const int DEFAULT_TTL_SECONDS = 300;

    private const string VERSION_KEY = 'storefront:version';

    private static ?bool $enabledOverride = null;

    /**
     * Caching runs in production, or anywhere `cache.storefront_enabled` is set.
     */
    public static function isEnabled(): bool
    {
        return self::$enabledOverride
            ?? (app()->isProduction() || (bool) config('cache.storefront_enabled', false));
    }

    public static function enable(): void
    {
        self::$enabledOverride = true;
    }

    public static function disable(): void
    {
        self::$enabledOverride = false;
    }

    public static function resetState(): void
    {
        self::$enabledOverride = null;
    }

    /**
     * The cached value for the key, or the callback's result, stored for the TTL. Runs the
     * callback every time while caching is disabled. Objects are stored as the plain data
     * they turn into as JSON, so build arrays or strings here, not models to call later.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(CacheKey|string $key, Closure $callback, ?int $ttlSeconds = null): mixed
    {
        if (! self::isEnabled()) {
            return $callback();
        }

        $name = $key instanceof CacheKey ? $key->value : $key;

        return Cache::remember(
            'storefront:'.self::version().':'.$name,
            $ttlSeconds ?? (int) config('cache.storefront_ttl', self::DEFAULT_TTL_SECONDS),
            static fn (): mixed => self::toPlainData($callback()),
        );
    }

    /**
     * The value as the browser would receive it: only arrays, strings, numbers and booleans.
     *
     * The cache refuses to restore PHP objects (`cache.serializable_classes`), so a Money or a
     * nested API resource would be stored fine and come back broken on the next visit.
     */
    private static function toPlainData(mixed $value): mixed
    {
        return json_decode(
            json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Make every cached storefront entry stale.
     */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::ulid());
    }

    private static function version(): string
    {
        return (string) Cache::get(self::VERSION_KEY, 'initial');
    }
}
