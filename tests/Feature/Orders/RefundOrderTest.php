<?php

declare(strict_types=1);

use App\Actions\Orders\RefundOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AdminUser;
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

it('keeps one refund row per refund, with who issued it', function () {
    $admin = AdminUser::factory()->superAdmin()->create();
    $order = Order::factory()->paid()->create([
        'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
        'total_cents' => 10000,
    ]);

    app(RefundOrder::class)->execute($order, Money::ofCents(2500), 'duplicate', admin: $admin);
    app(RefundOrder::class)->execute($order, Money::ofCents(7500), admin: $admin);

    expect($order->refunds()->pluck('amount_cents')->all())->toBe([2500, 7500]);
    expect($order->refunds()->first())
        ->reason->toBe('duplicate')
        ->admin_user_id->toBe($admin->id);
    expect($order->fresh()->status)->toBe(OrderStatus::Refunded);
});

it('refuses to refund an order that was never paid', function () {
    $order = Order::factory()->pendingPayment()->create([
        'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
    ]);

    $result = app(RefundOrder::class)->execute($order, Money::ofCents(100));

    expect($result->successful)->toBeFalse();
    expect($order->refunds()->exists())->toBeFalse();
});
