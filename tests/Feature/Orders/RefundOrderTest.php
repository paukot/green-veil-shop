<?php

use App\Actions\Orders\RefundOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Support\Money;

it('records partial refunds against the remaining balance', function () {
    $order = Order::factory()->paid()->create([
        'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
        'total_cents' => 10000,
    ]);

    $result = app(RefundOrder::class)->execute($order, Money::ofCents(3000));

    expect($result->successful)->toBeTrue();
    $order->refresh();
    expect($order->refunded_cents)->toBe(3000);
    expect($order->payment_status)->toBe(PaymentStatus::PartiallyRefunded);
    expect($order->refundableAmount()->cents)->toBe(7000);
});

it('marks the order refunded once partial refunds cover the total', function () {
    $order = Order::factory()->paid()->create([
        'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
        'total_cents' => 10000,
        'refunded_cents' => 6000,
    ]);

    app(RefundOrder::class)->execute($order, Money::ofCents(4000));

    $order->refresh();
    expect($order->payment_status)->toBe(PaymentStatus::Refunded);
    expect($order->status)->toBe(OrderStatus::Refunded);
});

it('rejects a refund larger than the remaining balance', function () {
    $order = Order::factory()->paid()->create([
        'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
        'total_cents' => 10000,
        'refunded_cents' => 9000,
    ]);

    $result = app(RefundOrder::class)->execute($order, Money::ofCents(2000));

    expect($result->successful)->toBeFalse();
    expect($order->fresh()->refunded_cents)->toBe(9000);
});
