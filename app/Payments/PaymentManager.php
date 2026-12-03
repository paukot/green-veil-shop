<?php

declare(strict_types=1);

namespace App\Payments;

use App\Actions\Orders\TransitionOrder;
use App\Enums\PaymentDriver;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Offline\OfflineGateway;
use App\Payments\Stripe\StripeGateway;

class PaymentManager
{
    public function __construct(
        protected StripeGateway $stripeGateway,
        protected TransitionOrder $transitionOrder,
    ) {}

    /** The gateway that took, or will take, the order's payment. */
    public function gatewayFor(Order $order): PaymentGateway
    {
        return $this->gateway($order->paymentDriver());
    }

    public function gateway(PaymentDriver $driver): PaymentGateway
    {
        return match ($driver) {
            PaymentDriver::Stripe => $this->stripeGateway,
            PaymentDriver::BankTransfer, PaymentDriver::CashOnDelivery => new OfflineGateway($this->transitionOrder, $driver),
        };
    }
}
