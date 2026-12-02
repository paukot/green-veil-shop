<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Staff confirm that a bank transfer arrived or cash was collected on delivery.
 *
 * An order still awaiting payment moves on to processing. One that was already swept as
 * unpaid stays cancelled: its stock may be sold, so the money is refunded instead.
 */
final class MarkOfflinePaymentReceived
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
    ) {}

    /**
     * @throws InvalidOrderTransition
     */
    public function execute(Order $order, ?AdminUser $admin = null): void
    {
        DB::transaction(function () use ($order, $admin): void {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $driver = $lockedOrder->paymentDriver();

            if (! $driver->isOffline()) {
                throw new InvalidOrderTransition("Order {$lockedOrder->number} is paid through Stripe, which confirms payment itself.");
            }

            $paidAt = now();

            $this->transitionOrder->execute(
                $lockedOrder,
                status: $lockedOrder->status === OrderStatus::PendingPayment ? OrderStatus::Processing : null,
                paymentStatus: PaymentStatus::Paid,
                note: $driver === PaymentDriver::CashOnDelivery ? 'Cash collected on delivery.' : 'Bank transfer received.',
                attributes: ['paid_at' => $paidAt],
                actor: $admin,
            );

            Payment::recordAttempt($lockedOrder, $driver, ['status' => PaymentStatus::Paid, 'paid_at' => $paidAt]);

            $order->setRawAttributes($lockedOrder->getAttributes(), true);
        });
    }
}
