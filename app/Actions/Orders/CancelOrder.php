<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Checkout\ReleaseOrderReservations;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class CancelOrder
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
        protected ReleaseOrderReservations $releaseOrderReservations,
    ) {}

    /**
     * Cancel an order that has not shipped or been paid, and give back its stock and promotion.
     *
     * A paid order is closed with a refund instead, so the money and the stock are settled
     * together and nothing is cancelled with the customer's money still held.
     *
     * @throws InvalidOrderTransition
     */
    public function execute(Order $order, ?string $note = null, ?Model $actor = null): void
    {
        DB::transaction(function () use ($order, $note, $actor): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_status->isCaptured()) {
                throw InvalidOrderTransition::paidOrderCancellation($lockedOrder);
            }

            $this->transitionOrder->execute($lockedOrder, OrderStatus::Cancelled, note: $note, actor: $actor);

            $this->releaseOrderReservations->execute($lockedOrder);

            $order->setRawAttributes($lockedOrder->getAttributes(), true);
        });
    }
}
