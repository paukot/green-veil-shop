<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Money was given back for an order, in part or in full, from the admin panel or the Stripe
 * dashboard. Dispatched once per refund, after it is committed.
 */
class OrderRefunded implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public Refund $refund,
    ) {}
}
