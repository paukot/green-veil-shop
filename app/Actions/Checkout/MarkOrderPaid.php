<?php

namespace App\Actions\Checkout;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarkOrderPaid
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
    ) {}

    /**
     * Mark an order and its payment as paid idempotently after verifying amount and currency.
     *
     * @param  array<string, mixed>  $sessionData
     *
     * @throws \Throwable
     */
    public function execute(Order $order, array $sessionData): bool
    {
        return DB::transaction(function () use ($order, $sessionData): bool {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->where('id', $order->id)->lockForUpdate()->first();

            if (! $lockedOrder) {
                return false;
            }

            // Already paid (and maybe refunded since): a repeat or late event changes nothing.
            if ($lockedOrder->payment_status->isCaptured() || $lockedOrder->payment_status === PaymentStatus::Refunded) {
                return true;
            }

            $amountTotal = $sessionData['amount_total'] ?? $sessionData['amount'] ?? null;
            $currency = strtolower($sessionData['currency'] ?? '');
            $expectedCurrency = strtolower($lockedOrder->currency);
            $expectedAmount = $lockedOrder->total->toStripeAmount();

            // Assert currency matches
            if (! empty($currency) && $currency !== $expectedCurrency) {
                Log::alert("Stripe payment currency mismatch for order {$lockedOrder->id}", [
                    'expected' => $expectedCurrency,
                    'received' => $currency,
                    'order_id' => $lockedOrder->id,
                ]);

                return false;
            }

            if ($amountTotal === null) {
                Log::alert("Stripe payment for order {$lockedOrder->id} carried no amount; refusing to mark it paid.", [
                    'order_id' => $lockedOrder->id,
                ]);

                return false;
            }

            // Assert amount matches
            if ((int) $amountTotal !== $expectedAmount) {
                Log::alert("Stripe payment amount mismatch for order {$lockedOrder->id}", [
                    'expected_cents' => $expectedAmount,
                    'received_cents' => $amountTotal,
                    'order_id' => $lockedOrder->id,
                ]);

                return false;
            }

            $rawId = (string) ($sessionData['id'] ?? '');
            $paymentIntentId = $sessionData['payment_intent']
                ?? (str_starts_with($rawId, 'pi_') ? $rawId : null)
                ?? $lockedOrder->stripe_payment_intent_id;

            $sessionId = str_starts_with($rawId, 'cs_')
                ? $rawId
                : $lockedOrder->stripe_session_id;

            $chargeId = str_starts_with($rawId, 'ch_')
                ? $rawId
                : ($sessionData['latest_charge'] ?? $sessionData['charge'] ?? $lockedOrder->stripe_charge_id);

            // Enrich customer contact details from Stripe customer_details if missing
            $customerDetails = is_array($sessionData['customer_details'] ?? null)
                ? $sessionData['customer_details']
                : [];

            $customerName = $lockedOrder->customer_name;
            if (empty($customerName) && ! empty($customerDetails['name'])) {
                $customerName = (string) $customerDetails['name'];
            }

            $customerPhone = $lockedOrder->customer_phone;
            if (empty($customerPhone) && ! empty($customerDetails['phone'])) {
                $customerPhone = (string) $customerDetails['phone'];
            }

            // Money arrived for an order whose stock and promotion were already given back
            // (expired, swept, failed or cancelled). Record the payment truthfully, but do not
            // fulfil it: the reserved items may already be sold to someone else.
            $paidAfterRelease = $lockedOrder->reservations_released_at !== null;

            $paidAt = now();
            $orderUpdates = [
                'paid_at' => $paidAt,
                'stripe_payment_intent_id' => $paymentIntentId,
                'stripe_session_id' => $sessionId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
            ];

            if (! empty($chargeId)) {
                $orderUpdates['stripe_charge_id'] = $chargeId;
            }

            $this->transitionOrder->execute(
                $lockedOrder,
                status: $paidAfterRelease ? null : OrderStatus::Processing,
                paymentStatus: PaymentStatus::Paid,
                note: $paidAfterRelease
                    ? 'Payment confirmed by Stripe after the order had been cancelled. Needs a refund or re-fulfilment.'
                    : 'Payment confirmed by Stripe.',
                attributes: $orderUpdates,
            );

            $paymentUpdates = [
                'stripe_payment_intent_id' => $paymentIntentId,
                'status' => PaymentStatus::Paid,
                'paid_at' => $paidAt,
            ];

            if (! empty($chargeId)) {
                $paymentUpdates['stripe_charge_id'] = $chargeId;
            }

            Payment::recordAttempt($lockedOrder, 'stripe', $paymentUpdates, $sessionId);

            if ($paidAfterRelease) {
                Log::alert("Order {$lockedOrder->number} ({$lockedOrder->id}) was paid after its reservations were released. It needs manual review (refund or re-fulfilment).", [
                    'order_id' => $lockedOrder->id,
                    'status' => $lockedOrder->status->value,
                ]);

                return true;
            }

            Log::info("Order {$lockedOrder->number} ({$lockedOrder->id}) marked as paid via Stripe.");

            return true;
        });
    }
}
