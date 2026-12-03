<?php

declare(strict_types=1);

namespace App\Payments\Stripe;

use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\DTOs\CheckoutResult;
use App\Payments\DTOs\RefundResult;
use App\Support\Money;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;
use Throwable;

class StripeGateway implements PaymentGateway
{
    public function __construct(
        protected StripeClient $client,
    ) {}

    /**
     * Whether the shop talks to Stripe's test environment: a test secret key, or a local or
     * testing app, which never holds live keys.
     */
    public static function isTestMode(): bool
    {
        return str_starts_with((string) config('services.stripe.secret'), 'sk_test_') || app()->environment('local', 'testing');
    }

    /** A link into the matching Stripe dashboard, e.g. dashboardUrl("payments/pi_123"). */
    public static function dashboardUrl(string $path = ''): string
    {
        return (self::isTestMode() ? 'https://dashboard.stripe.com/test/' : 'https://dashboard.stripe.com/').ltrim($path, '/');
    }

    public function createCheckout(Order $order): CheckoutResult
    {
        try {
            $order->loadMissing(['items', 'deliveryOption', 'promotion']);

            if ($order->items->isEmpty()) {
                return CheckoutResult::failed('Cannot create Stripe checkout session for an order without items.');
            }

            $currency = strtolower($order->currency);
            $lineItems = [];

            foreach ($order->items as $item) {
                $productData = ['name' => $item->displayName()];

                if (! empty($item->sku)) {
                    $productData['description'] = "SKU: {$item->sku}";
                }

                $lineItems[] = [
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => $productData,
                        'unit_amount' => $item->unit_price->toStripeAmount(),
                    ],
                    'quantity' => $item->quantity,
                ];
            }

            $deliveryCents = $order->shipping->toStripeAmount();
            if ($deliveryCents > 0) {
                $deliveryName = $order->deliveryOption->name ?? 'Standard Delivery';
                $lineItems[] = [
                    'price_data' => [
                        'currency' => $currency,
                        'product_data' => [
                            'name' => "Shipping ({$deliveryName})",
                        ],
                        'unit_amount' => $deliveryCents,
                    ],
                    'quantity' => 1,
                ];
            }

            $params = [
                'mode' => 'payment',
                'adaptive_pricing' => [
                    'enabled' => false,
                ],
                'customer_email' => $order->customer_email,
                'client_reference_id' => (string) $order->id,
                'metadata' => [
                    'order_id' => (string) $order->id,
                    'public_id' => $order->public_id,
                    'order_number' => $order->number,
                ],
                'payment_intent_data' => [
                    'metadata' => [
                        'order_id' => (string) $order->id,
                        'public_id' => $order->public_id,
                        'order_number' => $order->number,
                    ],
                    'description' => "Order {$order->number}",
                ],
                'line_items' => $lineItems,
                'success_url' => url('/checkout/success?order='.$order->public_id),
                'cancel_url' => url('/checkout/cancel?order='.$order->public_id),
                'expires_at' => time() + (31 * 60),
            ];

            $discountCents = $order->discount->toStripeAmount();
            if ($discountCents > 0) {
                $params['discounts'] = [
                    ['coupon' => $this->couponFor($order, $discountCents, $currency)],
                ];
            }

            // Stripe rejects a reused key whose parameters differ, and `expires_at` changes on
            // every attempt, so the key follows the parameters: an identical double submit is
            // de-duplicated while a later retry creates a fresh session.
            $session = $this->client->checkout->sessions->create($params, [
                'idempotency_key' => "order_{$order->public_id}_".hash('sha256', (string) json_encode($params)),
            ]);

            if ($session->url === null) {
                return CheckoutResult::failed('Stripe did not return a checkout page for this payment.');
            }

            return CheckoutResult::success(
                redirectUrl: $session->url,
                sessionId: $session->id,
            );
        } catch (ApiErrorException $e) {
            Log::error('Stripe Checkout session creation failed: '.$e->getMessage(), [
                'order_id' => $order->id,
                'public_id' => $order->public_id,
            ]);

            return CheckoutResult::failed($e->getMessage());
        } catch (Throwable $e) {
            Log::error('Unexpected error during Stripe checkout creation: '.$e->getMessage(), [
                'order_id' => $order->id,
            ]);

            return CheckoutResult::failed('An unexpected error occurred while preparing your payment session.');
        }
    }

    /**
     * The Stripe coupon carrying the order's discount, shared by every order with the same
     * promotion and amount instead of one throwaway coupon per order.
     *
     * Our cart works out the discount (targeted lines, minimums), so Stripe only ever sees a
     * fixed amount off. Its ID is derived from what it does, so creating it twice is harmless:
     * the second attempt finds it already exists and uses it.
     *
     * @throws ApiErrorException
     */
    private function couponFor(Order $order, int $discountCents, string $currency): string
    {
        $promotion = $order->promotion;
        $couponId = $promotion !== null
            ? "gv-promo-{$promotion->id}-{$discountCents}-{$currency}"
            : "gv-discount-{$discountCents}-{$currency}";

        try {
            $this->client->coupons->create([
                'id' => $couponId,
                'amount_off' => $discountCents,
                'currency' => $currency,
                'duration' => 'once',
                'name' => $promotion?->code !== null && $promotion->code !== ''
                    ? "Discount ({$promotion->code})"
                    : ($promotion->name ?? 'Order discount'),
            ]);
        } catch (InvalidRequestException $e) {
            if ($e->getStripeCode() !== 'resource_already_exists') {
                throw $e;
            }
        }

        return $couponId;
    }

    public function expireCheckout(Order $order): bool
    {
        if (empty($order->stripe_session_id)) {
            return true;
        }

        try {
            $this->client->checkout->sessions->expire($order->stripe_session_id);

            return true;
        } catch (ApiErrorException $e) {
            // Stripe refuses to expire a session that is no longer open. Ask which way it closed:
            // a completed one means a payment is on its way through the webhook.
            try {
                $session = $this->client->checkout->sessions->retrieve($order->stripe_session_id);

                return $session->status === 'expired';
            } catch (Throwable $retrieveError) {
                Log::warning("Could not expire or inspect Stripe session for order {$order->number}: {$retrieveError->getMessage()}", [
                    'order_id' => $order->id,
                    'expire_error' => $e->getMessage(),
                ]);

                return false;
            }
        }
    }

    public function refund(Order $order, Money $amount, ?string $reason = null): RefundResult
    {
        try {
            $params = [];
            if ($order->stripe_payment_intent_id) {
                $params['payment_intent'] = $order->stripe_payment_intent_id;
            } elseif ($order->stripe_charge_id) {
                $params['charge'] = $order->stripe_charge_id;
            } else {
                return RefundResult::failed('No Stripe payment intent or charge ID found to refund.');
            }

            $params['amount'] = $amount->toStripeAmount();

            if ($reason && in_array($reason, ['duplicate', 'fraudulent', 'requested_by_customer'], true)) {
                $params['reason'] = $reason;
            }

            $params['metadata'] = [
                'order_id' => (string) $order->id,
                'public_id' => (string) $order->public_id,
                'order_number' => (string) $order->number,
            ];

            // Keyed on the balance already refunded, so a retried request for the same refund
            // is de-duplicated by Stripe while the next, separate refund gets a new key.
            $options = ['idempotency_key' => "refund_{$order->public_id}_{$order->refunded_cents}_{$amount->cents}"];

            $refund = $this->client->refunds->create($params, $options);

            return RefundResult::success($refund->id);
        } catch (ApiErrorException $e) {
            Log::error('Stripe refund failed: '.$e->getMessage(), [
                'order_id' => $order->id,
                'amount_cents' => $amount->cents,
            ]);

            return RefundResult::failed($e->getMessage());
        } catch (Throwable $e) {
            Log::error('Unexpected error during Stripe refund: '.$e->getMessage());

            return RefundResult::failed('An unexpected error occurred while processing the refund.');
        }
    }
}
