<?php

declare(strict_types=1);

namespace App\Events;

use App\Actions\Reviews\SubmitReview;
use App\Models\Review;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A customer wrote a review, which now waits for a moderator.
 *
 * Dispatched by {@see SubmitReview}.
 */
class ReviewSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Review $review,
    ) {}
}
