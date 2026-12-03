<?php

declare(strict_types=1);

namespace App\Payments\Contracts;

use App\Models\Order;
use App\Payments\DTOs\CheckoutResult;
use App\Payments\DTOs\RefundResult;
use App\Support\Money;

interface PaymentGateway
{
    /**
     * Create a checkout session or process payment for the given order.
     */
    public function createCheckout(Order $order): CheckoutResult;

    /**
     * Close the order's open checkout so it can no longer be paid.
     *
     * @return bool False when the checkout was already completed, so the order must not be expired.
     */
    public function expireCheckout(Order $order): bool;

    /**
     * Give back part or all of the money captured for an order.
     */
    public function refund(Order $order, Money $amount, ?string $reason = null): RefundResult;
}
