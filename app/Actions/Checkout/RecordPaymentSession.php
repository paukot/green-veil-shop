<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Enums\PaymentDriver;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;

final class RecordPaymentSession
{
    /**
     * Remember the order's current checkout session and open an unpaid attempt for it.
     *
     * A retried checkout opens a new session, so it gets a payment row of its own.
     */
    public function execute(Order $order, PaymentDriver $driver, ?string $sessionId): void
    {
        if (empty($sessionId)) {
            return;
        }

        $order->update(['stripe_session_id' => $sessionId]);

        Payment::recordAttempt($order, $driver, ['status' => PaymentStatus::Unpaid], $sessionId);
    }
}
