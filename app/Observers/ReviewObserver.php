<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Review;
use App\Services\Cache\StorefrontCache;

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

        // The home page's cached featured product cards show the rating.
        StorefrontCache::flush();
    }
}
