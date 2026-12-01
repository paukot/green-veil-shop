<?php

namespace App\Actions\Orders;

use App\Actions\Checkout\ReleaseOrderReservations;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderRefunded;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Refund;
use App\Support\Money;

/**
 * Write down money that has already gone back to the customer.
 *
 * Shared by refunds issued from the admin panel ({@see RefundOrder}) and refunds Stripe reports
 * through its webhook, so both leave the same trail: a refund row, the running total on the
 * order, a history entry and an {@see OrderRefunded} event. The caller must hold the order lock.
 */
class RecordRefund
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
        protected ReleaseOrderReservations $releaseOrderReservations,
    ) {}

    public function execute(
        Order $order,
        Money $amount,
        ?string $reason = null,
        ?string $providerRefundId = null,
        bool $restock = false,
        ?AdminUser $admin = null,
    ): Refund {
        $refunded = $order->refunded->add($amount);
        $isFullRefund = $refunded->greaterThanOrEqual($order->total);
        $paymentStatus = $isFullRefund ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;

        $capturedPayment = $order->payments()
            ->whereIn('status', [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded])
            ->latest('id')
            ->first();

        $restocked = $restock && $this->releaseOrderReservations->execute($order);

        /** @var Refund $refund */
        $refund = $order->refunds()->create([
            'payment_id' => $capturedPayment?->id,
            'amount_cents' => $amount->cents,
            'currency' => $order->currency,
            'reason' => $reason,
            'provider_refund_id' => $providerRefundId,
            'admin_user_id' => $admin?->id,
            'restocked' => $restocked,
        ]);

        $this->transitionOrder->execute(
            $order,
            status: $isFullRefund ? OrderStatus::Refunded : null,
            paymentStatus: $paymentStatus,
            note: "Refunded {$amount->format()}".($reason ? " ({$refund->reasonLabel()})" : '').'.',
            attributes: ['refunded_cents' => $refunded->cents],
            actor: $admin,
        );

        $capturedPayment?->update(['status' => $paymentStatus]);

        OrderRefunded::dispatch($order, $refund);

        return $refund;
    }
}
