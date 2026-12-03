<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\SliderItem;
use App\Models\User;

test('all factories create valid model instances without constraint errors', function () {
    $user = User::factory()->create();
    expect($user)->toBeInstanceOf(User::class);

    $category = Category::factory()->withChildren(2)->withProducts(2)->create();
    expect($category->children)->toHaveCount(2)
        ->and($category->products)->toHaveCount(2);

    $inactiveCat = Category::factory()->inactive()->create();
    expect($inactiveCat->is_active)->toBeFalse();

    $product = Product::factory()->featured()->inStock(15)->withImages(2)->create();
    expect($product->is_featured)->toBeTrue()
        ->and($product->variants)->toHaveCount(1)
        ->and(defaultVariant($product)->stock_quantity)->toBe(15)
        ->and($product->min_price_cents)->toBe(defaultVariant($product)->price_cents)
        ->and($product->images)->toHaveCount(2);

    $outOfStock = Product::factory()->outOfStock()->create();
    expect(defaultVariant($outOfStock)->stock_quantity)->toBe(0)
        ->and($outOfStock->isInStock())->toBeFalse();

    $shades = Product::factory()->withVariants(3)->create();
    expect($shades->variants)->toHaveCount(3)
        ->and($shades->variants->where('is_default', true))->toHaveCount(1);

    $order = Order::factory()->forUser($user)->paid()->withItems(3, 20.00)->create();
    expect($order->user_id)->toBe($user->id)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Processing)
        ->and($order->items)->toHaveCount(3)
        ->and($order->subtotal_cents)->toBe(6000);

    $cartItem = CartItem::factory()->forUser($user)->forProduct($product, 3)->create();
    expect($cartItem->user_id)->toBe($user->id)
        ->and($cartItem->variant->product_id)->toBe($product->id)
        ->and($cartItem->quantity)->toBe(3)
        ->and($cartItem->lineTotal()->cents)->toBe(3 * defaultVariant($product)->price_cents);

    $delivery = DeliveryOption::factory()->standard()->create();
    expect($delivery->code)->toBe('standard');

    $paymentOption = PaymentOption::factory()->stripe()->create();
    expect($paymentOption->code)->toBe('stripe');

    $payment = Payment::factory()->forOrder($order)->paid()->create();
    expect($payment->order_id)->toBe($order->id)
        ->and($payment->status)->toBe(PaymentStatus::Paid);

    $promotion = Promotion::factory()->percentage(20)->create();
    expect($promotion->discount_value)->toBe(2000)
        ->and($promotion->formattedValue())->toBe('20%');

    $slider = SliderItem::factory()->visible()->create();
    expect($slider->is_active)->toBeTrue();
});
