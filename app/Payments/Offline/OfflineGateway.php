<?php

declare(strict_types=1);

namespace App\Payments\Offline;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\DTOs\CheckoutResult;
use App\Payments\DTOs\RefundResult;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Bank transfer and cash on delivery: no money moves online, so staff confirm it by hand.
 */
class OfflineGateway implements PaymentGateway
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
        protected PaymentDriver $driver,
    ) {}

    public function createCheckout(Order $order): CheckoutResult
    {
        Payment::recordAttempt($order, $this->driver, ['status' => PaymentStatus::Unpaid]);

        // Cash on delivery is confirmed at the door, so the order can be prepared right away.
        // A bank transfer waits for the money to arrive.
        if ($this->driver === PaymentDriver::CashOnDelivery) {
            $this->transitionOrder->execute($order, OrderStatus::Processing, note: 'Cash on delivery: payment collected at the door.');
        }

        return CheckoutResult::completedDirectly();
    }

    public function expireCheckout(Order $order): bool
    {
        return true;
    }

    public function refund(Order $order, Money $amount, ?string $reason = null): RefundResult
    {
        return RefundResult::success('offline_refund_'.Str::lower((string) Str::ulid()));
    }
}
