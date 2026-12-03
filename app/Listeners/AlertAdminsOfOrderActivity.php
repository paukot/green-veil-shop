<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Events\OrderPaid;
use App\Events\OrderPlaced;
use App\Services\AdminAlerts;

/**
 * Puts orders that need staff into the admin panel's notification bell: newly paid ones,
 * offline-payment ones to prepare, and money that arrived for an already cancelled order.
 */
class AlertAdminsOfOrderActivity
{
    public function __construct(
        protected AdminAlerts $adminAlerts,
    ) {}

    public function handle(OrderPlaced|OrderPaid $event): void
    {
        $order = $event->order;

        if ($event instanceof OrderPlaced) {
            // Stripe orders are announced once paid; offline ones need staff from the start.
            if ($order->paymentDriver()->isOffline()) {
                $this->adminAlerts->orderNeedsAttention(
                    $order,
                    "New order {$order->number}",
                    "{$order->total->format()} by ".mb_strtolower($order->paymentDriver()->getLabel()).', awaiting staff.',
                    'info',
                );
            }

            return;
        }

        if ($order->status === OrderStatus::Cancelled) {
            $this->adminAlerts->orderNeedsAttention(
                $order,
                "Payment for cancelled order {$order->number}",
                "{$order->total->format()} arrived after the order was cancelled and its stock released. Refund it or fulfil it by hand.",
                'danger',
            );

            return;
        }

        $this->adminAlerts->orderNeedsAttention(
            $order,
            "Order {$order->number} paid",
            "{$order->total->format()} received. Ready to prepare.",
            'success',
        );
    }
}
