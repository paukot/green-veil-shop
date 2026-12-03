<?php

declare(strict_types=1);

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\ExpireOrder;
use App\Actions\Orders\MarkOfflinePaymentReceived;
use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Payments\Stripe\StripeGateway;

describe('cancelling', function () {
    it('cancels an unpaid order and gives its stock back', function () {
        $product = Product::factory()->withDefaultVariant(['stock_quantity' => 4, 'track_inventory' => true])->create();
        $order = Order::factory()->pendingPayment()->create();
        OrderItem::factory()->for($order)->forProduct($product, 2)->create();

        app(CancelOrder::class)->execute($order, 'Customer changed their mind.');

        expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
        expect(defaultVariant($product)->stock_quantity)->toBe(6);
        expect($order->transitions()->get()->last()->note)->toBe('Customer changed their mind.');
    });

    it('refuses to cancel a paid order, which must be refunded instead', function () {
        $product = Product::factory()->withDefaultVariant(['stock_quantity' => 4, 'track_inventory' => true])->create();
        $order = Order::factory()->paid()->create();
        OrderItem::factory()->for($order)->forProduct($product, 2)->create();

        expect(fn () => app(CancelOrder::class)->execute($order))
            ->toThrow(InvalidOrderTransition::class, 'can only be closed with a refund');

        expect($order->fresh()->status)->toBe(OrderStatus::Processing);
        expect(defaultVariant($product)->stock_quantity)->toBe(4);
    });
});

describe('expiring', function () {
    it('cancels an unpaid order, marks its payment expired and releases it', function () {
        $order = Order::factory()->pendingPayment()->create();

        expect(app(ExpireOrder::class)->execute($order, 'Timed out.'))->toBeTrue();

        $order->refresh();
        expect($order->status)->toBe(OrderStatus::Cancelled);
        expect($order->payment_status)->toBe(PaymentStatus::Expired);
        expect($order->reservations_released_at)->not->toBeNull();
        expect(Payment::where('order_id', $order->id)->sole()->status)->toBe(PaymentStatus::Expired);
    });

    it('leaves a paid order alone', function () {
        $order = Order::factory()->paid()->create();

        expect(app(ExpireOrder::class)->execute($order, 'Timed out.'))->toBeFalse();
        expect($order->fresh()->status)->toBe(OrderStatus::Processing);
    });

    it('lets the sweep skip an order whose Stripe checkout completed meanwhile', function () {
        $order = Order::factory()->pendingPayment()->create([
            'payment_option_id' => PaymentOption::factory()->stripe()->create()->id,
            'stripe_session_id' => 'cs_test_completed',
            'placed_at' => now()->subHours(3),
        ]);

        $gateway = Mockery::mock(StripeGateway::class);
        $gateway->shouldReceive('expireCheckout')->once()->andReturnFalse();
        $this->app->instance(StripeGateway::class, $gateway);

        $this->artisan('orders:sweep-stale')->assertSuccessful();

        expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
    });
});

describe('offline payments', function () {
    it('moves a bank transfer order on once the money arrives', function () {
        $order = Order::factory()->pendingPayment()->create([
            'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
        ]);

        app(MarkOfflinePaymentReceived::class)->execute($order);

        $order->refresh();
        expect($order->status)->toBe(OrderStatus::Processing);
        expect($order->payment_status)->toBe(PaymentStatus::Paid);
        expect($order->paid_at)->not->toBeNull();
        expect(Payment::where('order_id', $order->id)->sole())
            ->driver->toBe(PaymentDriver::BankTransfer)
            ->status->toBe(PaymentStatus::Paid);
    });

    it('refuses to confirm a Stripe payment by hand', function () {
        $order = Order::factory()->pendingPayment()->create([
            'payment_option_id' => PaymentOption::factory()->stripe()->create()->id,
        ]);

        expect(fn () => app(MarkOfflinePaymentReceived::class)->execute($order))
            ->toThrow(InvalidOrderTransition::class);
    });
});
