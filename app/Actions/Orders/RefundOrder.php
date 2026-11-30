<?php

namespace App\Actions\Orders;

use App\Actions\Checkout\ReleaseOrderReservations;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\DTOs\RefundResult;
use App\Payments\PaymentManager;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class RefundOrder
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected ReleaseOrderReservations $releaseOrderReservations,
    ) {}

    /**
     * Refund part or all of an order's remaining balance through its payment gateway.
     *
     * The order row stays locked for the gateway call, so a double-submitted refund waits and
     * then sees the reduced balance instead of refunding twice.
     */
    public function execute(Order $order, Money $amount, string $reason = 'requested_by_customer', bool $restock = false): RefundResult
    {
        return DB::transaction(function () use ($order, $amount, $reason, $restock): RefundResult {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->with('paymentOption')->whereKey($order->id)->lockForUpdate()->first();

            if (! $lockedOrder) {
                return RefundResult::failed('The order no longer exists.');
            }

            $refundable = $lockedOrder->refundableAmount();

            if (! $amount->isPositive() || $amount->greaterThan($refundable)) {
                return RefundResult::failed('The refund amount must be between '.Money::ofCents(1, $refundable->currency)->format().' and the remaining '.$refundable->format().'.');
            }

            $driver = $lockedOrder->paymentOption->driver ?? ($lockedOrder->stripe_payment_intent_id ? 'stripe' : 'offline');
            $result = $this->paymentManager->gateway($driver)->refund($lockedOrder, $amount->toStripeAmount(), $reason);

            if (! $result->successful) {
                return $result;
            }

            $refunded = $lockedOrder->refunded->add($amount);
            $isFullRefund = $refunded->greaterThanOrEqual($lockedOrder->total);
            $paymentStatus = $isFullRefund ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;

            $lockedOrder->update([
                'refunded_cents' => $refunded->cents,
                'payment_status' => $paymentStatus,
                'status' => $isFullRefund ? OrderStatus::Refunded : $lockedOrder->status,
            ]);

            Payment::query()->where('order_id', $lockedOrder->id)->update(['status' => $paymentStatus]);

            if ($restock) {
                $this->releaseOrderReservations->execute($lockedOrder);
            }

            return $result;
        });
    }
}
