<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Cache\StorefrontCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps cached storefront data in step with the admin panel: any change to a row of a model
 * the storefront caches makes every cached storefront entry stale.
 */
final class StorefrontCacheObserver
{
    public function saved(Model $model): void
    {
        StorefrontCache::flush();
    }

    public function deleted(Model $model): void
    {
        StorefrontCache::flush();
    }

    public function restored(Model $model): void
    {
        StorefrontCache::flush();
    }
}
