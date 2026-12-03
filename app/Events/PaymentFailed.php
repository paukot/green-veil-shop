<?php

declare(strict_types=1);

namespace App\Events;

use App\Actions\Orders\TransitionOrder;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A payment attempt for an order failed. The checkout may still be open for another try.
 *
 * Dispatched by {@see TransitionOrder} once the change is committed.
 */
class PaymentFailed implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
    ) {}
}
