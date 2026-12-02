<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class MarkOrderPaymentFailed
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
        protected ReleaseOrderReservations $releaseOrderReservations,
    ) {}

    /**
     * Record a failed payment attempt.
     *
     * A declined card inside an open Stripe Checkout session is not final (the shopper can try
     * another card), so reservations are only released when the failure ends the checkout.
     */
    public function execute(Order $order, ?string $reason = null, bool $releaseReservations = true): void
    {
        DB::transaction(function () use ($order, $reason, $releaseReservations): void {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->where('id', $order->id)->lockForUpdate()->first();

            // A failure reported after the order was paid, refunded or expired is stale.
            if (! $lockedOrder || ! in_array($lockedOrder->payment_status, [PaymentStatus::Unpaid, PaymentStatus::Failed], true)) {
                return;
            }

            $reason ??= 'Payment failed';
            $endsCheckout = $releaseReservations && $lockedOrder->status->canTransitionTo(OrderStatus::Cancelled);

            $this->transitionOrder->execute(
                $lockedOrder,
                status: $endsCheckout ? OrderStatus::Cancelled : null,
                paymentStatus: PaymentStatus::Failed,
                note: $reason,
            );

            Payment::recordAttempt($lockedOrder, $lockedOrder->paymentDriver(), [
                'status' => PaymentStatus::Failed,
                'failure_reason' => $reason,
            ]);

            if ($endsCheckout) {
                $this->releaseOrderReservations->execute($lockedOrder);
            }

            $order->setRawAttributes($lockedOrder->getAttributes(), true);

            Log::warning("Order {$lockedOrder->number} marked payment failed: {$reason}");
        });
    }
}
