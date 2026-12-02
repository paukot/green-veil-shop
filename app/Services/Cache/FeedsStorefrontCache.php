<?php

declare(strict_types=1);

namespace App\Services\Cache;

use App\Observers\StorefrontCacheObserver;

/**
 * A model whose rows appear in cached storefront data. {@see StorefrontCacheObserver} flushes
 * what it names whenever a row is saved, deleted or restored.
 */
interface FeedsStorefrontCache
{
    /** @return list<CacheFlushChain> */
    public function storefrontCaches(): array;
}
