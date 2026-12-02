<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Models\AdminUser;
use App\Models\Order;
use App\Payments\DTOs\RefundResult;
use App\Payments\PaymentManager;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

final class RefundOrder
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected RecordRefund $recordRefund,
    ) {}

    /**
     * Refund part or all of an order's remaining balance through its payment gateway.
     *
     * The order row stays locked for the gateway call, so a double-submitted refund waits and
     * then sees the reduced balance instead of refunding twice.
     */
    public function execute(
        Order $order,
        Money $amount,
        string $reason = 'requested_by_customer',
        bool $restock = false,
        ?AdminUser $admin = null,
    ): RefundResult {
        return DB::transaction(function () use ($order, $amount, $reason, $restock, $admin): RefundResult {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->with('paymentOption')->whereKey($order->id)->lockForUpdate()->first();

            if (! $lockedOrder) {
                return RefundResult::failed('The order no longer exists.');
            }

            if (! $lockedOrder->payment_status->isCaptured()) {
                return RefundResult::failed('Only a paid order can be refunded.');
            }

            $refundable = $lockedOrder->refundableAmount();

            if (! $amount->isPositive() || $amount->greaterThan($refundable)) {
                return RefundResult::failed('The refund amount must be between '.Money::ofCents(1, $refundable->currency)->format().' and the remaining '.$refundable->format().'.');
            }

            $result = $this->paymentManager->gatewayFor($lockedOrder)->refund($lockedOrder, $amount, $reason);

            if (! $result->successful) {
                return $result;
            }

            $this->recordRefund->execute(
                $lockedOrder,
                $amount,
                $reason,
                providerRefundId: $result->refundId,
                restock: $restock,
                admin: $admin,
            );

            $order->setRawAttributes($lockedOrder->getAttributes(), true);

            return $result;
        });
    }
}
