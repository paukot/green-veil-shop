<?php

declare(strict_types=1);

namespace App\Events;

use App\Actions\Reviews\ModerateReview;
use App\Models\Review;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A moderator published or turned down a review.
 *
 * Dispatched by {@see ModerateReview}.
 */
class ReviewModerated implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Review $review,
    ) {}
}
