<?php

declare(strict_types=1);

namespace App\Actions\Reviews;

use App\Enums\ReviewStatus;
use App\Events\ReviewModerated;
use App\Models\AdminUser;
use App\Models\Review;
use App\Observers\ReviewObserver;

/**
 * Publish or turn down a review. The product's rating follows through {@see ReviewObserver}.
 */
final class ModerateReview
{
    public function execute(Review $review, ReviewStatus $status, ?AdminUser $moderator = null): Review
    {
        if ($status === ReviewStatus::Pending || $review->status === $status) {
            return $review;
        }

        $review->update([
            'status' => $status,
            'moderated_by' => $moderator?->id,
            'moderated_at' => now(),
        ]);

        ReviewModerated::dispatch($review);

        return $review;
    }
}
