<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\CacheKey;
use App\Models\Review;
use App\Services\Cache\AppCache;

/**
 * Keeps a product's cached rating in step with its approved reviews, however a review changes:
 * moderation, an admin edit or a deletion.
 */
class ReviewObserver
{
    public function saved(Review $review): void
    {
        if ($review->wasRecentlyCreated || $review->wasChanged(['status', 'rating', 'product_id'])) {
            $this->refresh($review);
        }
    }

    public function deleted(Review $review): void
    {
        $this->refresh($review);
    }

    private function refresh(Review $review): void
    {
        $review->product->refreshRating();

        // The only cached product cards are the home page's featured ones; catalogue facets
        // and category lists hold no ratings, so they stay warm.
        AppCache::forget(CacheKey::HomeFeaturedProducts);
    }
}
