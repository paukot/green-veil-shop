<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewSubmitted;
use App\Services\AdminAlerts;

/**
 * Puts every new review into the admin panel's bell, so it does not sit unmoderated.
 */
class AlertAdminsOfPendingReview
{
    public function __construct(
        protected AdminAlerts $adminAlerts,
    ) {}

    public function handle(ReviewSubmitted $event): void
    {
        $this->adminAlerts->reviewAwaitingModeration($event->review);
    }
}
