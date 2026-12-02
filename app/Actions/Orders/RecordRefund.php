<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Checkout\ReleaseOrderReservations;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderRefunded;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Refund;
use App\Services\DocumentNumbers;
use App\Support\Money;

/**
 * Write down money that has already gone back to the customer.
 *
 * Shared by refunds issued from the admin panel ({@see RefundOrder}) and refunds Stripe reports
 * through its webhook, so both leave the same trail: a refund row, the running total on the
 * order, a history entry and an {@see OrderRefunded} event. The caller must hold the order lock.
 */
final class RecordRefund
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
        protected ReleaseOrderReservations $releaseOrderReservations,
        protected DocumentNumbers $documentNumbers,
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

        // VAT goes back at the rate the order was taxed at. The last refund takes whatever VAT
        // is left, so the credit notes add up to exactly the invoice's VAT.
        $vatRemaining = $order->tax->subtract(Money::ofCents((int) $order->refunds()->sum('tax_cents'), $order->currency))->clampToZero();
        $vat = $isFullRefund ? $vatRemaining : $amount->includedTax($order->tax_rate_bps)->min($vatRemaining);

        /** @var Refund $refund */
        $refund = $order->refunds()->create([
            'payment_id' => $capturedPayment?->id,
            'amount_cents' => $amount->cents,
            'tax_cents' => $vat->cents,
            'currency' => $order->currency,
            'credit_note_number' => $this->documentNumbers->next(DocumentNumbers::CREDIT_NOTE),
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
