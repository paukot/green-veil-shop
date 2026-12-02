<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Checkout\ReleaseOrderReservations;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Close an order whose payment never arrived and give its stock and promotion back.
 *
 * Used when Stripe reports an expired Checkout Session and by the stale-order sweep.
 */
final class ExpireOrder
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
        protected ReleaseOrderReservations $releaseOrderReservations,
    ) {}

    /**
     * @return bool Whether this call expired the order. False when it was paid, already expired, or past fulfilment.
     */
    public function execute(Order $order, string $reason): bool
    {
        return DB::transaction(function () use ($order, $reason): bool {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $lockedOrder || ! $this->isAwaitingPayment($lockedOrder)) {
                return false;
            }

            $this->transitionOrder->execute(
                $lockedOrder,
                status: OrderStatus::Cancelled,
                paymentStatus: PaymentStatus::Expired,
                note: $reason,
            );

            Payment::recordAttempt($lockedOrder, $lockedOrder->paymentDriver(), [
                'status' => PaymentStatus::Expired,
                'failure_reason' => $reason,
            ]);

            $this->releaseOrderReservations->execute($lockedOrder);

            Log::info("Order {$lockedOrder->number} expired: {$reason}");

            return true;
        });
    }

    private function isAwaitingPayment(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Cancelled], true)
            && in_array($order->payment_status, [PaymentStatus::Unpaid, PaymentStatus::Failed], true);
    }
}
