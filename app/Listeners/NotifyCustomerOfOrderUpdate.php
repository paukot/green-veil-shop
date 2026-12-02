<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Events\OrderCancelled;
use App\Events\OrderDelivered;
use App\Events\OrderPaid;
use App\Events\OrderPlaced;
use App\Events\OrderRefunded;
use App\Events\OrderShipped;
use App\Events\PaymentFailed;
use App\Notifications\OrderUpdate;

/**
 * Tells a signed-in customer what happened to their order. Guest orders have no account to
 * notify until they are claimed, so they are skipped.
 */
class NotifyCustomerOfOrderUpdate
{
    public function handle(OrderPlaced|OrderPaid|OrderShipped|OrderDelivered|OrderCancelled|OrderRefunded|PaymentFailed $event): void
    {
        $order = $event->order;
        $customer = $order->user;

        if ($customer === null) {
            return;
        }

        $notification = match (true) {
            // A card payment is announced once it is confirmed; an offline one starts here.
            $event instanceof OrderPlaced => $order->paymentDriver() === PaymentDriver::Stripe
                ? null
                : OrderUpdate::for($order, 'placed', 'Order received', "Thank you! We have your order {$order->number} for {$order->total->format()}."),
            // Money that arrived after the order was cancelled is refunded by staff; a
            // "payment confirmed" message for a cancelled order would only confuse.
            $event instanceof OrderPaid => $order->status === OrderStatus::Cancelled
                ? null
                : OrderUpdate::for($order, 'paid', 'Payment confirmed', "We received {$order->total->format()} for order {$order->number} and are preparing it."),
            $event instanceof OrderShipped => OrderUpdate::for($order, 'shipped', 'On its way', "Order {$order->number} has left our studio."),
            $event instanceof OrderDelivered => OrderUpdate::for($order, 'delivered', 'Delivered', "Order {$order->number} has been delivered. Enjoy!"),
            $event instanceof OrderCancelled => OrderUpdate::for($order, 'cancelled', 'Order cancelled', "Order {$order->number} was cancelled and nothing was charged."),
            $event instanceof OrderRefunded => OrderUpdate::for($order, 'refunded', 'Refund issued', "We refunded {$event->refund->amount->format()} for order {$order->number}. It can take a few days to reach your account."),
            // A declined card that ended the checkout is announced by the cancellation.
            $event instanceof PaymentFailed => $order->status === OrderStatus::PendingPayment
                ? OrderUpdate::for($order, 'payment_failed', 'Payment not completed', "The payment for order {$order->number} did not go through. You can try again from the order page.")
                : null,
        };

        if ($notification !== null) {
            $customer->notify($notification);
        }
    }
}
