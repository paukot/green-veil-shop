<?php

declare(strict_types=1);

namespace App\Events;

use App\Actions\Orders\TransitionOrder;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Payment for an order was captured. The order may be cancelled already, when the money arrived after its reservations were released.
 *
 * Dispatched by {@see TransitionOrder} once the change is committed.
 */
class OrderPaid implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
    ) {}
}
