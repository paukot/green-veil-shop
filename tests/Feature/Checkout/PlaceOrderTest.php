<?php

declare(strict_types=1);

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
use App\Models\ProductVariant;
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
        defaultVariant($product)->id => $quantity,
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
            'unit_price_cents' => 3200,
            'quantity' => 2,
            'line_total_cents' => 6400,
        ]);

        $payment = Payment::factory()->paid()->create(['order_id' => $order->id, 'amount_cents' => 6400, 'currency' => 'EUR']);

        expect($order->items)->toHaveCount(1);
        expect($order->items->first()->product_name)->toBe('Rose Damascena Facial Mist');
        expect($order->payments)->toHaveCount(1);
        expect($order->payments->first()->status)->toBe(PaymentStatus::Paid);
    });

    it('creates order with snapshots and decrements stock', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 500, 'free_threshold_cents' => 10000]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['price_cents' => 3000, 'stock_quantity' => 10, 'track_inventory' => true])->create(['is_active' => true]);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            defaultVariant($product)->id => 2,
        ]);

        $action = app(PlaceOrder::class);
        $order = $action->execute($request, makeCheckoutData($delivery, $payment));

        expect($order->status)->toBe(OrderStatus::PendingPayment);
        expect($order->payment_status)->toBe(PaymentStatus::Unpaid);
        expect($order->subtotal_cents)->toBe(6000);
        expect($order->shipping_cents)->toBe(500);
        expect($order->total_cents)->toBe(6500);
        expect($order->items)->toHaveCount(1);
        expect($order->items->first()->product_name)->toBe($product->name);
        expect($order->items->first()->unit_price_cents)->toBe(3000);

        expect(defaultVariant($product)->stock_quantity)->toBe(8);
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
            defaultVariant($product)->id => 1,
        ]);

        $action = app(PlaceOrder::class);

        expect(fn () => $action->execute($request, makeCheckoutData($delivery, $payment)))
            ->toThrow(ValidationException::class);
    });

    it('throws validation exception when insufficient stock is available', function () {
        $delivery = DeliveryOption::factory()->create();
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['stock_quantity' => 2, 'track_inventory' => true])->create(['is_active' => true]);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            defaultVariant($product)->id => 5,
        ]);

        $action = app(PlaceOrder::class);

        expect(fn () => $action->execute($request, makeCheckoutData($delivery, $payment)))
            ->toThrow(ValidationException::class);

        expect(defaultVariant($product)->stock_quantity)->toBe(2);
    });

    it('applies the automatic promotion and ignores expired ones', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['price_cents' => 10000, 'track_inventory' => false])->create(['is_active' => true]);

        Promotion::factory()->create([
            'code' => null,
            'applies_to_all_products' => true,
            'is_active' => true,
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 5000,
            'ends_at' => now()->subDay(),
        ]);

        $activePromo = Promotion::factory()->create([
            'code' => null,
            'applies_to_all_products' => true,
            'is_active' => true,
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 1000,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            defaultVariant($product)->id => 1,
        ]);

        $action = app(PlaceOrder::class);
        $order = $action->execute($request, makeCheckoutData($delivery, $payment));

        expect($order->subtotal_cents)->toBe(10000);
        expect($order->discount_cents)->toBe(1000);
        expect($order->total_cents)->toBe(9000);
        expect($order->promotion_id)->toBe($activePromo->id);
    });

    it('release order stock returns reserved stock back to inventory', function () {
        $product = Product::factory()->withDefaultVariant(['stock_quantity' => 5, 'track_inventory' => true])->create([]);

        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [
            defaultVariant($product)->id => 2,
        ]);

        $order = app(PlaceOrder::class)->execute($request, makeCheckoutData($delivery, $payment));
        expect(defaultVariant($product)->stock_quantity)->toBe(3);

        app(ReleaseOrderReservations::class)->execute($order);
        expect(defaultVariant($product)->stock_quantity)->toBe(5);
    });

    it('does not apply a coded promotion the shopper never entered', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['price_cents' => 10000, 'track_inventory' => false])->create([]);
        Promotion::factory()->percentage(50)->create(['applies_to_all_products' => true]);

        $order = app(PlaceOrder::class)->execute(guestCheckoutRequest($product), makeCheckoutData($delivery, $payment));

        expect($order->promotion_id)->toBeNull();
        expect($order->total_cents)->toBe(10000);
    });

    it('applies the automatic promotion with the largest discount and counts its use', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['price_cents' => 10000, 'track_inventory' => false])->create([]);
        Promotion::factory()->automatic()->percentage(10)->create(['applies_to_all_products' => true]);
        $bestPromotion = Promotion::factory()->automatic()->fixed(25.00)->create(['applies_to_all_products' => true, 'times_used' => 0]);

        $order = app(PlaceOrder::class)->execute(guestCheckoutRequest($product), makeCheckoutData($delivery, $payment));

        expect($order->promotion_id)->toBe($bestPromotion->id);
        expect($order->total_cents)->toBe(7500);
        expect($bestPromotion->fresh()->times_used)->toBe(1);
    });

    it('stops applying an automatic promotion once its usage limit is reached', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['price_cents' => 10000, 'track_inventory' => false])->create([]);
        Promotion::factory()->automatic()->percentage(10)->create([
            'applies_to_all_products' => true,
            'usage_limit' => 1,
            'times_used' => 1,
        ]);

        $order = app(PlaceOrder::class)->execute(guestCheckoutRequest($product), makeCheckoutData($delivery, $payment));

        expect($order->promotion_id)->toBeNull();
    });

    it('counts a guest\'s earlier orders by email towards the per-customer promotion limit', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['price_cents' => 10000, 'track_inventory' => false])->create([]);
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
            ->and($order->total_cents)->toBe(10000);
    });

    it('refuses the order instead of silently dropping a chosen promotion that stopped applying', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->withDefaultVariant(['price_cents' => 10000, 'track_inventory' => true, 'stock_quantity' => 5])->create([]);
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

        expect(defaultVariant($product)->stock_quantity)->toBe(5)
            ->and($request->session()->has('applied_promotion_id'))->toBeFalse()
            ->and(Order::query()->whereNull('promotion_id')->exists())->toBeFalse();
    });
});

describe('Purchasable variants', function () {
    it('charges each variant its own price and snapshots its name and SKU', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 0]);
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->price(20.00)->create(['name' => 'Velvet Lip Tint']);
        $rosewood = ProductVariant::factory()->for($product)->price(24.50)->inStock(5)->create(['name' => '03 Rosewood', 'sku' => 'VLT-03']);

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [defaultVariant($product)->id => 1, $rosewood->id => 2]);

        $order = app(PlaceOrder::class)->execute($request, makeCheckoutData($delivery, $payment));

        expect($order->subtotal_cents)->toBe(2000 + 2 * 2450)
            ->and($order->total_cents)->toBe(6900);

        $line = $order->items->firstWhere('product_variant_id', $rosewood->id);
        expect($line)
            ->product_id->toBe($product->id)
            ->product_name->toBe('Velvet Lip Tint')
            ->variant_name->toBe('03 Rosewood')
            ->sku->toBe('VLT-03')
            ->unit_price_cents->toBe(2450)
            ->line_total_cents->toBe(4900);
    });

    it('only reserves stock of the variant that was bought', function () {
        $delivery = DeliveryOption::factory()->create();
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->inStock(4)->create();
        $sibling = ProductVariant::factory()->for($product)->inStock(9)->create();

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [defaultVariant($product)->id => 3]);

        app(PlaceOrder::class)->execute($request, makeCheckoutData($delivery, $payment));

        expect(defaultVariant($product)->stock_quantity)->toBe(1)
            ->and($sibling->fresh()->stock_quantity)->toBe(9);
    });

    it('refuses to oversell one variant even when a sibling has stock', function () {
        $delivery = DeliveryOption::factory()->create();
        $payment = PaymentOption::factory()->stripe()->create();
        $product = Product::factory()->inStock(1)->create();
        ProductVariant::factory()->for($product)->inStock(50)->create();

        $request = Request::create('/checkout', 'POST');
        $request->setLaravelSession(app('session.store'));
        $request->session()->put('cart', [defaultVariant($product)->id => 2]);

        expect(fn () => app(PlaceOrder::class)->execute($request, makeCheckoutData($delivery, $payment)))
            ->toThrow(ValidationException::class);

        expect(Order::count())->toBe(0);
    });

    it('returns released stock to the variant it came from', function () {
        $product = Product::factory()->inStock(2)->create();
        $sibling = ProductVariant::factory()->for($product)->inStock(5)->create();
        $order = Order::factory()->create();
        OrderItem::factory()->forVariant($sibling, 3)->create(['order_id' => $order->id]);

        app(ReleaseOrderReservations::class)->execute($order);

        expect($sibling->fresh()->stock_quantity)->toBe(8)
            ->and(defaultVariant($product)->stock_quantity)->toBe(2);
    });
});
