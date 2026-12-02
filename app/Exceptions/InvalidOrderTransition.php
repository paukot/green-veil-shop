<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use DomainException;

/**
 * Thrown when code asks an order to move to a status its current one does not allow.
 *
 * It signals a bug or a race (two admins acting on the same order), so it is reported. Callers
 * that offer the change to a person, such as the admin actions, catch it and show the message.
 */
class InvalidOrderTransition extends DomainException
{
    public static function forStatus(Order $order, OrderStatus $from, OrderStatus $to): self
    {
        return new self("Order {$order->number} cannot move from {$from->getLabel()} to {$to->getLabel()}.");
    }

    public static function forPaymentStatus(Order $order, PaymentStatus $from, PaymentStatus $to): self
    {
        return new self("Order {$order->number} payment cannot move from {$from->getLabel()} to {$to->getLabel()}.");
    }

    public static function paidOrderCancellation(Order $order): self
    {
        return new self("Order {$order->number} has been paid, so it can only be closed with a refund.");
    }
}
