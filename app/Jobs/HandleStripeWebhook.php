<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Checkout\MarkOrderPaid;
use App\Actions\Checkout\MarkOrderPaymentFailed;
use App\Actions\Orders\ExpireOrder;
use App\Actions\Orders\RecordRefund;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\StripeEvent;
use App\Services\AdminAlerts;
use App\Support\Money;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HandleStripeWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * Seconds to wait before each retry.
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(
        public readonly int $stripeEventRecordId,
    ) {}

    public function handle(): void
    {
        // Claim the event under a row lock: a duplicate delivery processed concurrently
        // waits here and then sees processed_at set, so an event is applied once.
        DB::transaction(function (): void {
            /** @var StripeEvent|null $eventRecord */
            $eventRecord = StripeEvent::query()->whereKey($this->stripeEventRecordId)->lockForUpdate()->first();

            if (! $eventRecord || $eventRecord->processed_at !== null) {
                return;
            }

            $this->process($eventRecord);

            $eventRecord->update(['processed_at' => now()]);
        });
    }

    /**
     * The event kept failing after every retry: the order it concerns is now out of step with
     * Stripe, so staff are told instead of the failure sitting unseen in the failed-jobs table.
     */
    public function failed(?Throwable $exception): void
    {
        $eventRecord = StripeEvent::query()->find($this->stripeEventRecordId);
        $label = $eventRecord ? "{$eventRecord->type} ({$eventRecord->stripe_event_id})" : "#{$this->stripeEventRecordId}";

        Log::error("Stripe webhook {$label} failed after {$this->tries} attempts.", [
            'stripe_event_record_id' => $this->stripeEventRecordId,
            'exception' => $exception?->getMessage(),
        ]);

        $order = $eventRecord?->order_id ? Order::query()->find($eventRecord->order_id) : null;
        $body = "Stripe event {$label} could not be applied: ".($exception?->getMessage() ?? 'unknown error').'. Check the order against the Stripe dashboard.';

        if ($order) {
            app(AdminAlerts::class)->orderNeedsAttention($order, 'Stripe update failed', $body, 'danger');
        } else {
            app(AdminAlerts::class)->problem('Stripe update failed', $body);
        }
    }

    protected function process(StripeEvent $eventRecord): void
    {
        $type = $eventRecord->type;
        /** @var array<string, mixed> $dataObject */
        $dataObject = $eventRecord->payload['data']['object'] ?? [];

        $order = $this->resolveOrder($dataObject);

        if (! $order) {
            // Ids only: the payload carries the customer's name, email and address.
            Log::warning("Stripe webhook {$type} has no matching order.", [
                'stripe_event_id' => $eventRecord->stripe_event_id,
                'object_id' => $dataObject['id'] ?? null,
            ]);

            return;
        }

        if ($eventRecord->order_id !== $order->id) {
            $eventRecord->update(['order_id' => $order->id]);
        }

        match ($type) {
            'checkout.session.completed' => $this->handleSessionCompleted($order, $dataObject),
            'checkout.session.async_payment_succeeded',
            'payment_intent.succeeded',
            'charge.succeeded' => app(MarkOrderPaid::class)->execute($order, $dataObject),
            'checkout.session.async_payment_failed' => app(MarkOrderPaymentFailed::class)->execute(
                $order,
                $dataObject['last_payment_error']['message'] ?? 'Asynchronous payment failed',
            ),
            'checkout.session.expired' => app(ExpireOrder::class)->execute($order, 'Stripe checkout session expired without payment.'),
            // The shopper may still retry within the Checkout session; expiry releases the stock.
            'payment_intent.payment_failed' => app(MarkOrderPaymentFailed::class)->execute(
                $order,
                $dataObject['last_payment_error']['message'] ?? 'Payment intent failed',
                releaseReservations: false,
            ),
            'charge.refunded' => $this->handleChargeRefunded($order, $dataObject),
            default => Log::info("Unhandled Stripe webhook event: {$type}"),
        };
    }

    /**
     * @param  array<string, mixed>  $sessionData
     */
    protected function handleSessionCompleted(Order $order, array $sessionData): void
    {
        $paymentStatus = $sessionData['payment_status'] ?? 'unpaid';

        if ($paymentStatus === 'paid') {
            app(MarkOrderPaid::class)->execute($order, $sessionData);

            return;
        }

        Log::info("Order {$order->number} checkout session completed with payment_status: {$paymentStatus} (awaiting async confirmation).");
    }

    /**
     * Record money Stripe gave back that the shop has not written down yet.
     *
     * Stripe reports the cumulative refunded amount, so only the part above the order's running
     * total is new. A refund issued from the admin panel is recorded before this event arrives,
     * leaving nothing to add; one issued in the Stripe dashboard is recorded here.
     *
     * @param  array<string, mixed>  $chargeData
     */
    protected function handleChargeRefunded(Order $order, array $chargeData): void
    {
        DB::transaction(function () use ($order, $chargeData): void {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $lockedOrder || ! $lockedOrder->payment_status->isCaptured()) {
                return;
            }

            $amountRefunded = (int) ($chargeData['amount_refunded'] ?? 0);
            $newlyRefunded = min($amountRefunded, $lockedOrder->total_cents) - $lockedOrder->refunded_cents;

            if ($newlyRefunded <= 0) {
                return;
            }

            $isFullRefund = $amountRefunded >= $lockedOrder->total_cents;
            $latestRefund = $this->latestUnrecordedRefund($chargeData);

            app(RecordRefund::class)->execute(
                $lockedOrder,
                Money::ofCents($newlyRefunded, $lockedOrder->currency),
                reason: is_string($latestRefund['reason'] ?? null) ? $latestRefund['reason'] : null,
                providerRefundId: is_string($latestRefund['id'] ?? null) ? $latestRefund['id'] : null,
                // Stock that already left the warehouse is not put back.
                restock: $isFullRefund && ! $lockedOrder->status->hasShipped(),
            );

            Log::info("Order {$lockedOrder->number} refund of {$newlyRefunded} cents recorded from Stripe.");
        });
    }

    /**
     * The newest refund on the charge that has no row yet, if Stripe included the list.
     *
     * @param  array<string, mixed>  $chargeData
     * @return array<string, mixed>|null
     */
    protected function latestUnrecordedRefund(array $chargeData): ?array
    {
        $refunds = $chargeData['refunds']['data'] ?? [];

        if (! is_array($refunds)) {
            return null;
        }

        foreach ($refunds as $refund) {
            if (is_array($refund) && isset($refund['id']) && ! Refund::query()->where('provider_refund_id', $refund['id'])->exists()) {
                return $refund;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $dataObject
     */
    protected function resolveOrder(array $dataObject): ?Order
    {
        // 1. Direct metadata: order_id or client_reference_id
        $orderId = $dataObject['metadata']['order_id'] ?? $dataObject['client_reference_id'] ?? null;
        if (! empty($orderId)) {
            $order = Order::find($orderId);
            if ($order instanceof Order) {
                return $order;
            }
        }

        // 2. Direct metadata: public_id
        $publicId = $dataObject['metadata']['public_id'] ?? null;
        if (! empty($publicId)) {
            $order = Order::where('public_id', $publicId)->first();
            if ($order) {
                return $order;
            }
        }

        $rawId = (string) ($dataObject['id'] ?? '');
        $objectType = (string) ($dataObject['object'] ?? '');

        // 3. Checkout Session ID
        $sessionId = str_starts_with($rawId, 'cs_') || $objectType === 'checkout.session' ? $rawId : null;
        if (! empty($sessionId)) {
            $order = Order::where('stripe_session_id', $sessionId)->first()
                ?? Payment::where('stripe_session_id', $sessionId)->first()?->order;
            if ($order) {
                return $order;
            }
        }

        // 4. Payment Intent ID
        $paymentIntentId = $dataObject['payment_intent']
            ?? (str_starts_with($rawId, 'pi_') || $objectType === 'payment_intent' ? $rawId : null);

        if (! empty($paymentIntentId)) {
            $order = Order::where('stripe_payment_intent_id', $paymentIntentId)->first()
                ?? Payment::where('stripe_payment_intent_id', $paymentIntentId)->first()?->order;
            if ($order) {
                return $order;
            }
        }

        // 5. Charge ID
        $chargeId = str_starts_with($rawId, 'ch_') || $objectType === 'charge'
            ? $rawId
            : ($dataObject['charge'] ?? null);

        if (! empty($chargeId)) {
            return Order::where('stripe_charge_id', $chargeId)->first()
                ?? Payment::where('stripe_charge_id', $chargeId)->first()?->order;
        }

        return null;
    }
}
