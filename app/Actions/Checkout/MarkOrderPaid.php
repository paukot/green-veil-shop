<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Record that Stripe captured an order's payment, from a checkout session, payment intent or
 * charge. Safe to call again for the same payment: a repeat changes nothing.
 */
final class MarkOrderPaid
{
    public function __construct(
        protected TransitionOrder $transitionOrder,
    ) {}

    /**
     * Mark an order and its payment as paid idempotently after verifying amount and currency.
     *
     * @param  array<string, mixed>  $sessionData  The Stripe object that reported the payment.
     * @return bool Whether the order is paid now (false when the payment did not match it).
     *
     * @throws \Throwable
     */
    public function execute(Order $order, array $sessionData): bool
    {
        return DB::transaction(function () use ($order, $sessionData): bool {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $lockedOrder) {
                return false;
            }

            // Already paid (and maybe refunded since): a repeat or late event changes nothing.
            if ($lockedOrder->payment_status->isCaptured() || $lockedOrder->payment_status === PaymentStatus::Refunded) {
                return true;
            }

            if (! $this->paymentMatchesOrder($lockedOrder, $sessionData)) {
                return false;
            }

            $references = $this->stripeReferences($lockedOrder, $sessionData);

            // Money arrived for an order whose stock and promotion were already given back
            // (expired, swept, failed or cancelled). Record the payment truthfully, but do not
            // fulfil it: the reserved items may already be sold to someone else.
            $paidAfterRelease = $lockedOrder->reservations_released_at !== null;
            $paidAt = now();

            $this->transitionOrder->execute(
                $lockedOrder,
                status: $paidAfterRelease ? null : OrderStatus::Processing,
                paymentStatus: PaymentStatus::Paid,
                note: $paidAfterRelease
                    ? 'Payment confirmed by Stripe after the order had been cancelled. Needs a refund or re-fulfilment.'
                    : 'Payment confirmed by Stripe.',
                attributes: [
                    'paid_at' => $paidAt,
                    'stripe_payment_intent_id' => $references['payment_intent'],
                    'stripe_session_id' => $references['session'],
                    ...array_filter(['stripe_charge_id' => $references['charge']]),
                    ...$this->missingContactDetails($lockedOrder, $sessionData),
                ],
            );

            Payment::recordAttempt($lockedOrder, PaymentDriver::Stripe, [
                'stripe_payment_intent_id' => $references['payment_intent'],
                'status' => PaymentStatus::Paid,
                'paid_at' => $paidAt,
                ...array_filter(['stripe_charge_id' => $references['charge']]),
            ], $references['session']);

            if ($paidAfterRelease) {
                Log::alert("Order {$lockedOrder->number} ({$lockedOrder->id}) was paid after its reservations were released. It needs manual review (refund or re-fulfilment).", [
                    'order_id' => $lockedOrder->id,
                    'status' => $lockedOrder->status->value,
                ]);
            } else {
                Log::info("Order {$lockedOrder->number} ({$lockedOrder->id}) marked as paid via Stripe.");
            }

            return true;
        });
    }

    /**
     * Whether Stripe took exactly the order's total, in its currency. A mismatch is never
     * marked paid: it is logged for staff instead.
     *
     * @param  array<string, mixed>  $sessionData
     */
    private function paymentMatchesOrder(Order $order, array $sessionData): bool
    {
        $amountTotal = $sessionData['amount_total'] ?? $sessionData['amount'] ?? null;
        $currency = strtolower((string) ($sessionData['currency'] ?? ''));
        $expectedCurrency = strtolower($order->currency);
        $expectedAmount = $order->total->toStripeAmount();

        if ($currency !== '' && $currency !== $expectedCurrency) {
            Log::alert("Stripe payment currency mismatch for order {$order->id}", [
                'expected' => $expectedCurrency,
                'received' => $currency,
                'order_id' => $order->id,
            ]);

            return false;
        }

        if ($amountTotal === null) {
            Log::alert("Stripe payment for order {$order->id} carried no amount; refusing to mark it paid.", [
                'order_id' => $order->id,
            ]);

            return false;
        }

        if ((int) $amountTotal !== $expectedAmount) {
            Log::alert("Stripe payment amount mismatch for order {$order->id}", [
                'expected_cents' => $expectedAmount,
                'received_cents' => $amountTotal,
                'order_id' => $order->id,
            ]);

            return false;
        }

        return true;
    }

    /**
     * The Stripe IDs to keep on the order. Each event carries a different object (session
     * `cs_`, payment intent `pi_`, charge `ch_`), so whatever it does not name is kept as is.
     *
     * @param  array<string, mixed>  $sessionData
     * @return array{payment_intent: string|null, session: string|null, charge: string|null}
     */
    private function stripeReferences(Order $order, array $sessionData): array
    {
        $objectId = (string) ($sessionData['id'] ?? '');

        return [
            'payment_intent' => $sessionData['payment_intent']
                ?? (str_starts_with($objectId, 'pi_') ? $objectId : null)
                ?? $order->stripe_payment_intent_id,
            'session' => str_starts_with($objectId, 'cs_') ? $objectId : $order->stripe_session_id,
            'charge' => str_starts_with($objectId, 'ch_')
                ? $objectId
                : ($sessionData['latest_charge'] ?? $sessionData['charge'] ?? $order->stripe_charge_id),
        ];
    }

    /**
     * Name and phone from Stripe's checkout form, for whatever the order does not have yet.
     *
     * @param  array<string, mixed>  $sessionData
     * @return array{customer_name?: string, customer_phone?: string}
     */
    private function missingContactDetails(Order $order, array $sessionData): array
    {
        $details = is_array($sessionData['customer_details'] ?? null) ? $sessionData['customer_details'] : [];
        $filled = [];

        if (blank($order->customer_name) && filled($details['name'] ?? null)) {
            $filled['customer_name'] = (string) $details['name'];
        }

        if (blank($order->customer_phone) && filled($details['phone'] ?? null)) {
            $filled['customer_phone'] = (string) $details['phone'];
        }

        return $filled;
    }
}
