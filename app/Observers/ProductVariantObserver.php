<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cache\AppCache;

/**
 * Keeps the parent product's cached "from" price and single default variant in step with its
 * variants. Stock changes go through increment/decrement, which fire no `saved` event, so a
 * checkout never flushes the catalogue cache.
 */
class ProductVariantObserver
{
    public function saved(ProductVariant $variant): void
    {
        if ($variant->is_default && ($variant->wasRecentlyCreated || $variant->wasChanged('is_default'))) {
            ProductVariant::query()
                ->where('product_id', $variant->product_id)
                ->whereKeyNot($variant->id)
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        $this->refreshProduct($variant);
    }

    public function deleted(ProductVariant $variant): void
    {
        $this->refreshProduct($variant);
    }

    public function restored(ProductVariant $variant): void
    {
        $this->refreshProduct($variant);
    }

    private function refreshProduct(ProductVariant $variant): void
    {
        Product::withTrashed()->find($variant->product_id)?->refreshMinPrice();

        AppCache::catalog()->flush();
        AppCache::home()->flush();
    }
}
