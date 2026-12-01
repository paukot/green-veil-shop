<?php

namespace App\Payments;

use App\Actions\Orders\TransitionOrder;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Offline\OfflineGateway;
use App\Payments\Stripe\StripeGateway;
use InvalidArgumentException;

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

    public function gateway(string $driver): PaymentGateway
    {
        return match ($driver) {
            'stripe' => $this->stripeGateway,
            'bank_transfer', 'cod', 'offline' => new OfflineGateway($this->transitionOrder, $driver),
            default => throw new InvalidArgumentException("Unsupported payment driver: [{$driver}]."),
        };
    }
}
