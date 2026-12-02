<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\ReviewStatus;
use App\Events\ReviewModerated;
use App\Notifications\ReviewUpdate;

/**
 * Lets the author know their review was published or turned down.
 */
class NotifyCustomerOfReviewDecision
{
    public function handle(ReviewModerated $event): void
    {
        $review = $event->review;

        if ($review->status === ReviewStatus::Pending) {
            return;
        }

        $review->user->notify(ReviewUpdate::for($review));
    }
}
