<?php

declare(strict_types=1);

namespace App\Events;

use App\Actions\Orders\TransitionOrder;
use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * An order was placed and its stock and promotion reserved. It may still be awaiting payment.
 *
 * Dispatched by {@see TransitionOrder} once the change is committed.
 */
class OrderPlaced implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
    ) {}
}
