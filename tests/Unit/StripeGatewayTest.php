<?php

declare(strict_types=1);

use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promotion;
use App\Payments\Stripe\StripeGateway;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\Exception\InvalidRequestException;
use Stripe\StripeClient;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('creates checkout session with correct line items, amounts, metadata, expiry and idempotency key', function () {
    $delivery = DeliveryOption::factory()->create(['name' => 'Botanical Courier', 'price_cents' => 550]);

    $order = Order::factory()->create([
        'delivery_option_id' => $delivery->id,
        'customer_email' => 'lady.botanical@greenveil.test',
        'subtotal_cents' => 6000,
        'shipping_cents' => 550,
        'discount_cents' => 0,
        'total_cents' => 6550,
        'currency' => 'EUR',
    ]);

    $product = Product::factory()->withDefaultVariant(['sku' => 'GV-ROSE-50'])->create([]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_variant_id' => defaultVariant($product)->id,
        'product_name' => 'Rose Otto Night Nectar',
        'sku' => 'GV-ROSE-50',
        'unit_price_cents' => 3000,
        'quantity' => 2,
        'line_total_cents' => 6000,
    ]);

    $mockClient = Mockery::mock(StripeClient::class);
    $mockCheckout = Mockery::mock();
    $mockSessions = Mockery::mock();

    $mockClient->checkout = $mockCheckout;
    $mockCheckout->sessions = $mockSessions;

    $mockSessions->shouldReceive('create')
        ->once()
        ->withArgs(function (array $params, array $opts) use ($order) {
            // Check session mode and customer info
            expect($params['mode'])->toBe('payment');
            expect($params['adaptive_pricing']['enabled'])->toBeFalse();
            expect($params['customer_email'])->toBe('lady.botanical@greenveil.test');
            expect($params['client_reference_id'])->toBe((string) $order->id);

            // Check metadata
            expect($params['metadata']['order_id'])->toBe((string) $order->id);
            expect($params['metadata']['public_id'])->toBe($order->public_id);
            expect($params['metadata']['order_number'])->toBe($order->number);

            // Check URLs
            expect($params['success_url'])->toContain('/checkout/success?order='.$order->public_id);
            expect($params['cancel_url'])->toContain('/checkout/cancel?order='.$order->public_id);

            // Check expiry >= 30 minutes in future
            expect($params['expires_at'])->toBeGreaterThanOrEqual(time() + (30 * 60));

            // Check idempotency key
            expect($opts['idempotency_key'])->toBe("order_{$order->public_id}_".hash('sha256', (string) json_encode($params)));

            // Check line items count (1 product line item + 1 shipping line item)
            expect($params['line_items'])->toHaveCount(2);

            // Product line item
            $productItem = $params['line_items'][0];
            expect($productItem['price_data']['product_data']['name'])->toBe('Rose Otto Night Nectar – 50 ml');
            expect($productItem['price_data']['product_data']['description'])->toBe('SKU: GV-ROSE-50');
            expect($productItem['price_data']['currency'])->toBe('eur');
            expect($productItem['price_data']['unit_amount'])->toBe(3000); // 30.00 * 100 = 3000 cents
            expect($productItem['quantity'])->toBe(2);

            // Shipping line item
            $shippingItem = $params['line_items'][1];
            expect($shippingItem['price_data']['product_data']['name'])->toBe('Shipping (Botanical Courier)');
            expect($shippingItem['price_data']['unit_amount'])->toBe(550); // 5.50 * 100 = 550 cents
            expect($shippingItem['quantity'])->toBe(1);

            // Total minor units
            $totalCents = ($productItem['price_data']['unit_amount'] * $productItem['quantity'])
                + ($shippingItem['price_data']['unit_amount'] * $shippingItem['quantity']);
            expect($totalCents)->toBe(6550); // Exactly 65.50 EUR

            return true;
        })
        ->andReturn((object) [
            'id' => 'cs_test_mocked12345',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_mocked12345',
        ]);

    $gateway = new StripeGateway($mockClient);
    $result = $gateway->createCheckout($order);

    expect($result->successful)->toBeTrue();
    expect($result->sessionId)->toBe('cs_test_mocked12345');
    expect($result->redirectUrl)->toBe('https://checkout.stripe.com/c/pay/cs_test_mocked12345');
});

test('attaches the discount as a fixed-amount coupon', function () {
    $delivery = DeliveryOption::factory()->create(['name' => 'Eco Standard', 'price_cents' => 400]);

    // Order with €10 discount on €50 subtotal + €4 delivery = €44.00
    $order = Order::factory()->create([
        'delivery_option_id' => $delivery->id,
        'subtotal_cents' => 5000,
        'discount_cents' => 1000,
        'shipping_cents' => 400,
        'total_cents' => 4400,
        'currency' => 'EUR',
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Jasmine Serum',
        'unit_price_cents' => 5000,
        'quantity' => 1,
        'line_total_cents' => 5000,
    ]);

    $mockClient = Mockery::mock(StripeClient::class);
    $mockCheckout = Mockery::mock();
    $mockSessions = Mockery::mock();
    $mockCoupons = Mockery::mock();

    $mockClient->checkout = $mockCheckout;
    $mockCheckout->sessions = $mockSessions;
    $mockClient->coupons = $mockCoupons;

    $mockCoupons->shouldReceive('create')
        ->once()
        ->withArgs(function (array $params) {
            expect($params['id'])->toBe('gv-discount-1000-eur');
            expect($params['amount_off'])->toBe(1000); // €10.00 in cents
            expect($params['currency'])->toBe('eur');
            expect($params['duration'])->toBe('once');

            return true;
        })
        ->andReturn((object) ['id' => 'gv-discount-1000-eur']);

    $mockSessions->shouldReceive('create')
        ->once()
        ->withArgs(function (array $params) {
            // Line items retain their full price
            expect($params['line_items'][0]['price_data']['unit_amount'])->toBe(5000);
            expect($params['line_items'][1]['price_data']['unit_amount'])->toBe(400);

            // Discount attached via coupon
            expect($params['discounts'])->toBe([
                ['coupon' => 'gv-discount-1000-eur'],
            ]);

            return true;
        })
        ->andReturn((object) [
            'id' => 'cs_test_discounted',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_discounted',
        ]);

    $gateway = new StripeGateway($mockClient);
    $result = $gateway->createCheckout($order);

    expect($result->successful)->toBeTrue();
});

test('reuses the coupon another order with the same promotion and amount already created', function () {
    $promotion = Promotion::factory()->create(['code' => 'GLOW20']);
    $order = Order::factory()->create([
        'promotion_id' => $promotion->id,
        'subtotal_cents' => 5000,
        'discount_cents' => 1000,
        'shipping_cents' => 0,
        'total_cents' => 4000,
        'currency' => 'EUR',
    ]);
    OrderItem::factory()->for($order)->create(['unit_price_cents' => 5000, 'quantity' => 1, 'line_total_cents' => 5000]);
    $couponId = "gv-promo-{$promotion->id}-1000-eur";

    $mockClient = Mockery::mock(StripeClient::class);
    $mockClient->checkout = Mockery::mock();
    $mockClient->checkout->sessions = Mockery::mock();
    $mockClient->coupons = Mockery::mock();

    $mockClient->coupons->shouldReceive('create')
        ->once()
        ->withArgs(fn (array $params): bool => $params['id'] === $couponId && $params['name'] === 'Discount (GLOW20)')
        ->andThrow(InvalidRequestException::factory('Coupon already exists.', 400, null, null, null, 'resource_already_exists'));

    $mockClient->checkout->sessions->shouldReceive('create')
        ->once()
        ->withArgs(fn (array $params): bool => $params['discounts'] === [['coupon' => $couponId]])
        ->andReturn((object) ['id' => 'cs_test_reused', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_reused']);

    expect((new StripeGateway($mockClient))->createCheckout($order)->successful)->toBeTrue();
});

test('returns failed checkout result when Stripe API throws an exception', function () {
    $order = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $order->id]);

    $mockClient = Mockery::mock(StripeClient::class);
    $mockCheckout = Mockery::mock();
    $mockSessions = Mockery::mock();

    $mockClient->checkout = $mockCheckout;
    $mockCheckout->sessions = $mockSessions;

    $mockSessions->shouldReceive('create')
        ->once()
        ->andThrow(InvalidRequestException::factory('Stripe authentication key is invalid or restricted.'));

    $gateway = new StripeGateway($mockClient);
    $result = $gateway->createCheckout($order);

    expect($result->successful)->toBeFalse();
    expect($result->errorMessage)->toContain('Stripe authentication key is invalid or restricted.');
});

test('processes full refund via Stripe refunds API', function () {
    $order = Order::factory()->create(['stripe_payment_intent_id' => 'pi_test_full_refund_123', 'total_cents' => 8500]);

    $mockClient = Mockery::mock(StripeClient::class);
    $mockRefunds = Mockery::mock();
    $mockClient->refunds = $mockRefunds;

    $mockRefunds->shouldReceive('create')
        ->once()
        ->withArgs(function (array $params) use ($order) {
            expect($params['payment_intent'])->toBe('pi_test_full_refund_123');
            expect($params['amount'])->toBe(8500);
            expect($params['reason'])->toBe('requested_by_customer');
            expect($params['metadata']['order_id'])->toBe((string) $order->id);

            return true;
        })
        ->andReturn((object) [
            'id' => 're_test_full_refund_999',
            'status' => 'succeeded',
        ]);

    $gateway = new StripeGateway($mockClient);
    $result = $gateway->refund($order, Money::ofCents(8500), 'requested_by_customer');

    expect($result->successful)->toBeTrue();
    expect($result->refundId)->toBe('re_test_full_refund_999');
});

test('processes partial refund with specific amount via Stripe refunds API', function () {
    $order = Order::factory()->create(['stripe_payment_intent_id' => 'pi_test_partial_refund_456', 'total_cents' => 12000]);

    $mockClient = Mockery::mock(StripeClient::class);
    $mockRefunds = Mockery::mock();
    $mockClient->refunds = $mockRefunds;

    $mockRefunds->shouldReceive('create')
        ->once()
        ->withArgs(function (array $params) {
            expect($params['payment_intent'])->toBe('pi_test_partial_refund_456');
            expect($params['amount'])->toBe(2500);
            expect($params['reason'])->toBe('duplicate');

            return true;
        })
        ->andReturn((object) [
            'id' => 're_test_partial_refund_888',
            'status' => 'succeeded',
        ]);

    $gateway = new StripeGateway($mockClient);
    $result = $gateway->refund($order, Money::ofCents(2500), 'duplicate');

    expect($result->successful)->toBeTrue();
    expect($result->refundId)->toBe('re_test_partial_refund_888');
});

test('returns failed refund result when Stripe API throws an exception', function () {
    $order = Order::factory()->create([
        'stripe_payment_intent_id' => 'pi_test_error_refund',
    ]);

    $mockClient = Mockery::mock(StripeClient::class);
    $mockRefunds = Mockery::mock();
    $mockClient->refunds = $mockRefunds;

    $mockRefunds->shouldReceive('create')
        ->once()
        ->andThrow(InvalidRequestException::factory('This payment has already been refunded.'));

    $gateway = new StripeGateway($mockClient);
    $result = $gateway->refund($order, Money::ofCents(1000));

    expect($result->successful)->toBeFalse();
    expect($result->errorMessage)->toContain('This payment has already been refunded.');
});
