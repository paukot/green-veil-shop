<?php

use App\Actions\Checkout\CheckoutData;
use App\Actions\Checkout\PlaceOrder;
use App\Actions\Checkout\ReleaseOrderReservations;
use App\Enums\DiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

function makeCheckoutData(DeliveryOption $delivery, PaymentOption $payment, ?User $user = null): CheckoutData
{
    return new CheckoutData(
        customerName: 'Margot Botanical',
        customerEmail: 'margot@greenveil.test',
        customerPhone: '+353 1 234 5678',
        deliveryOptionId: $delivery->id,
        paymentOptionId: $payment->id,
        shippingAddress: [
            'line1' => '44 Herbarium Way',
            'city' => 'Dublin',
            'postal_code' => 'D04 K382',
            'country' => 'IE',
        ],
        billingAddress: [
            'line1' => '44 Herbarium Way',
            'city' => 'Dublin',
            'postal_code' => 'D04 K382',
            'country' => 'IE',
        ],
        notes: 'Please leave at front porch.',
        user: $user,
    );
}

/**
 * A checkout request carrying a guest cart of one product.
 */
function guestCheckoutRequest(Product $product, int $quantity = 1): Request
{
    $request = Request::create('/checkout', 'POST');
    $request->setLaravelSession(app('session.store'));
    $request->session()->put('cart', [
        $product->id => ['id' => $product->id, 'product_id' => $product->id, 'quantity' => $quantity],
    ]);

    return $request;
}

describe('PlaceOrder Action & Schema', function () {
    it('creates orders with valid ULID public_id, GV number, and relations', function () {
        $paymentOption = PaymentOption::factory()->stripe()->create();

        $order = Order::factory()->create([
            'payment_option_id' => $paymentOption->id,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        expect($order->public_id)->not->toBeEmpty();
        expect(strlen($order->public_id))->toBe(26);
        expect($order->number)->toStartWith('GV-');
        expect($order->paymentOption->id)->toBe($paymentOption->id);
        expect($order->status)->toBe(OrderStatus::PendingPayment);
        expect($order->payment_status)->toBe(PaymentStatus::Unpaid);

        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Rose Damascena Facial Mist',
            'unit_price' => 32.00,
            'quantity' => 2,
            'subtotal' => 64.00,
        ]);

        $payment = Payment::factory()->paid()->create([
            'order_id' => $order->id,
            'amount' => 64.00,
            'currency' => 'EUR',
        ]);

        expect($order->items)->toHaveCount(1);
        expect($order->items->first()->product_name)->toBe('Rose Damascena Facial Mist');
        expect($order->payments)->toHaveCount(1);
        expect($order->payments->first()->status)->toBe(PaymentStatus::Paid);
    });

    it('creates order with snapshots and decrements stock', function () {
        $delivery = DeliveryOption::factory()->create(['price' => 5.00, 'free_threshold' => 100.00]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create([
            'price' => 30.00,
            'stock_quantity' => 10,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            $product->id => ['id' => $product->id, 'product_id' => $product->id, 'quantity' => 2],
        ]);

        $action = app(PlaceOrder::class);
        $order = $action->execute($request, makeCheckoutData($delivery, $payment));

        expect($order->status)->toBe(OrderStatus::PendingPayment);
        expect($order->payment_status)->toBe(PaymentStatus::Unpaid);
        expect((float) $order->subtotal)->toBe(60.00);
        expect((float) $order->delivery_amount)->toBe(5.00);
        expect((float) $order->total)->toBe(65.00);
        expect($order->items)->toHaveCount(1);
        expect($order->items->first()->product_name)->toBe($product->name);
        expect((float) $order->items->first()->unit_price)->toBe(30.00);

        expect($product->fresh()->stock_quantity)->toBe(8);
    });

    it('throws validation exception when cart is empty', function () {
        $delivery = DeliveryOption::factory()->create();
        $payment = PaymentOption::factory()->stripe()->create();

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->forget('cart');

        $action = app(PlaceOrder::class);

        expect(fn () => $action->execute($request, makeCheckoutData($delivery, $payment)))
            ->toThrow(ValidationException::class);
    });

    it('throws validation exception when a cart product is inactive', function () {
        $delivery = DeliveryOption::factory()->create();
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create([
            'is_active' => false,
        ]);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            $product->id => ['id' => $product->id, 'product_id' => $product->id, 'quantity' => 1],
        ]);

        $action = app(PlaceOrder::class);

        expect(fn () => $action->execute($request, makeCheckoutData($delivery, $payment)))
            ->toThrow(ValidationException::class);
    });

    it('throws validation exception when insufficient stock is available', function () {
        $delivery = DeliveryOption::factory()->create();
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create([
            'stock_quantity' => 2,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            $product->id => ['id' => $product->id, 'product_id' => $product->id, 'quantity' => 5],
        ]);

        $action = app(PlaceOrder::class);

        expect(fn () => $action->execute($request, makeCheckoutData($delivery, $payment)))
            ->toThrow(ValidationException::class);

        expect($product->fresh()->stock_quantity)->toBe(2);
    });

    it('applies the automatic promotion and ignores expired ones', function () {
        $delivery = DeliveryOption::factory()->create(['price' => 0.00]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create([
            'price' => 100.00,
            'is_active' => true,
            'track_inventory' => false,
        ]);

        Promotion::factory()->create([
            'code' => null,
            'applies_to_all_products' => true,
            'is_active' => true,
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 50,
            'ends_at' => now()->subDay(),
        ]);

        $activePromo = Promotion::factory()->create([
            'code' => null,
            'applies_to_all_products' => true,
            'is_active' => true,
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 10,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            $product->id => ['id' => $product->id, 'product_id' => $product->id, 'quantity' => 1],
        ]);

        $action = app(PlaceOrder::class);
        $order = $action->execute($request, makeCheckoutData($delivery, $payment));

        expect((float) $order->subtotal)->toBe(100.00);
        expect((float) $order->discount_amount)->toBe(10.00);
        expect((float) $order->total)->toBe(90.00);
        expect($order->promotion_id)->toBe($activePromo->id);
    });

    it('release order stock returns reserved stock back to inventory', function () {
        $product = Product::factory()->create([
            'stock_quantity' => 5,
            'track_inventory' => true,
        ]);

        $delivery = DeliveryOption::factory()->create(['price' => 0.00]);
        $payment = PaymentOption::factory()->stripe()->create();

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            $product->id => ['id' => $product->id, 'product_id' => $product->id, 'quantity' => 2],
        ]);

        $order = app(PlaceOrder::class)->execute($request, makeCheckoutData($delivery, $payment));
        expect($product->fresh()->stock_quantity)->toBe(3);

        app(ReleaseOrderReservations::class)->execute($order);
        expect($product->fresh()->stock_quantity)->toBe(5);
    });

    it('does not apply a coded promotion the shopper never entered', function () {
        $delivery = DeliveryOption::factory()->create(['price' => 0.00]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create(['price' => 100.00, 'track_inventory' => false]);
        Promotion::factory()->percentage(50)->create(['applies_to_all_products' => true]);

        $order = app(PlaceOrder::class)->execute(guestCheckoutRequest($product), makeCheckoutData($delivery, $payment));

        expect($order->promotion_id)->toBeNull();
        expect((float) $order->total)->toBe(100.00);
    });

    it('applies the automatic promotion with the largest discount and counts its use', function () {
        $delivery = DeliveryOption::factory()->create(['price' => 0.00]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create(['price' => 100.00, 'track_inventory' => false]);
        Promotion::factory()->automatic()->percentage(10)->create(['applies_to_all_products' => true]);
        $bestPromotion = Promotion::factory()->automatic()->fixed(25.00)->create(['applies_to_all_products' => true, 'times_used' => 0]);

        $order = app(PlaceOrder::class)->execute(guestCheckoutRequest($product), makeCheckoutData($delivery, $payment));

        expect($order->promotion_id)->toBe($bestPromotion->id);
        expect((float) $order->total)->toBe(75.00);
        expect($bestPromotion->fresh()->times_used)->toBe(1);
    });

    it('stops applying an automatic promotion once its usage limit is reached', function () {
        $delivery = DeliveryOption::factory()->create(['price' => 0.00]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create(['price' => 100.00, 'track_inventory' => false]);
        Promotion::factory()->automatic()->percentage(10)->create([
            'applies_to_all_products' => true,
            'usage_limit' => 1,
            'times_used' => 1,
        ]);

        $order = app(PlaceOrder::class)->execute(guestCheckoutRequest($product), makeCheckoutData($delivery, $payment));

        expect($order->promotion_id)->toBeNull();
    });

    it('counts a guest\'s earlier orders by email towards the per-customer promotion limit', function () {
        $delivery = DeliveryOption::factory()->create(['price' => 0.00]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create(['price' => 100.00, 'track_inventory' => false]);
        $promotion = Promotion::factory()->automatic()->percentage(10)->create([
            'applies_to_all_products' => true,
            'usage_limit_per_user' => 1,
        ]);
        Order::factory()->guest()->create([
            'customer_email' => 'margot@greenveil.test',
            'promotion_id' => $promotion->id,
            'status' => OrderStatus::Processing,
        ]);

        $order = app(PlaceOrder::class)->execute(guestCheckoutRequest($product), makeCheckoutData($delivery, $payment));

        expect($order->promotion_id)->toBeNull()
            ->and((float) $order->total)->toBe(100.00);
    });

    it('refuses the order instead of silently dropping a chosen promotion that stopped applying', function () {
        $delivery = DeliveryOption::factory()->create(['price' => 0.00]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->create(['price' => 100.00, 'track_inventory' => true, 'stock_quantity' => 5]);
        $promotion = Promotion::factory()->percentage(20)->create([
            'applies_to_all_products' => true,
            'usage_limit_per_user' => 1,
        ]);
        Order::factory()->guest()->create([
            'customer_email' => 'margot@greenveil.test',
            'promotion_id' => $promotion->id,
            'status' => OrderStatus::Processing,
        ]);

        $request = guestCheckoutRequest($product, 2);
        $request->session()->put('applied_promotion_id', $promotion->id);

        expect(fn () => app(PlaceOrder::class)->execute($request, makeCheckoutData($delivery, $payment)))
            ->toThrow(ValidationException::class);

        expect($product->fresh()->stock_quantity)->toBe(5)
            ->and($request->session()->has('applied_promotion_id'))->toBeFalse()
            ->and(Order::query()->whereNull('promotion_id')->exists())->toBeFalse();
    });
});
