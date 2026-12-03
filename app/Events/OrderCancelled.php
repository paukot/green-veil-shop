<?php

declare(strict_types=1);

namespace App\Events;

use App\Actions\Orders\TransitionOrder;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * An order was cancelled before it shipped, and its reservations were released.
 *
 * Dispatched by {@see TransitionOrder} once the change is committed.
 */
class OrderCancelled implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
    ) {}
}
