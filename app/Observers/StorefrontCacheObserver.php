<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Cache\FeedsStorefrontCache;

/**
 * Keeps cached storefront data in step with the admin panel: any change to a row flushes the
 * caches its model says it feeds.
 */
final class StorefrontCacheObserver
{
    public function saved(FeedsStorefrontCache $model): void
    {
        $this->flush($model);
    }

    public function deleted(FeedsStorefrontCache $model): void
    {
        $this->flush($model);
    }

    public function restored(FeedsStorefrontCache $model): void
    {
        $this->flush($model);
    }

    private function flush(FeedsStorefrontCache $model): void
    {
        foreach ($model->storefrontCaches() as $cache) {
            $cache->flush();
        }
    }
}
