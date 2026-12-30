<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\User;

/*
 * End to end, in a real browser: what the feature tests cannot see is the Vue side of
 * checkout. The bag lives in local storage and reaches the server through a debounced sync,
 * which has to be flushed before checkout opens, and the guest's order is claimed by the
 * session that placed it once they register.
 *
 * Elements are found the way a shopper finds them, by role and accessible name or by label.
 */

beforeEach(function () {
    $this->product = Product::factory()->price(40.00)->create(['name' => 'Rosehip Renewal Serum']);
    DeliveryOption::factory()->standard()->create();
    PaymentOption::factory()->bankTransfer()->create();
});

it('lets a guest buy a product, then register and find the order in their account', function () {
    $page = visit(route('products.show', $this->product));

    $page->assertSee('Rosehip Renewal Serum')
        ->click(buttonNamed('Add to bag'))
        ->assertSee('Added to bag')
        ->navigate(route('cart.index'))
        ->assertSee('Rosehip Renewal Serum')
        ->click(buttonNamed('Checkout'))
        ->assertPathIs('/checkout')
        ->fill(fieldLabelled('Full name'), 'Rosemary Green')
        ->fill(fieldLabelled('Email'), 'rosemary@example.com')
        ->fill(fieldLabelled('Address Line 1'), '10 Botanical Way')
        ->fill(fieldLabelled('City'), 'Galway')
        ->fill(fieldLabelled('Postal Code / Eircode'), 'H91 AB12')
        ->click(buttonNamed('Place order'))
        ->assertSee('Thank you, Rosemary Green')
        ->assertSee('Awaiting bank transfer')
        ->assertNoJavaScriptErrors();

    $order = Order::query()->sole();

    expect($order->customer_email)->toBe('rosemary@example.com')
        ->and($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($order->user_id)->toBeNull()
        ->and($order->total->cents)->toBe(4000 + 499);

    $page->navigate(route('register'))
        ->fill(fieldLabelled('Full Name'), 'Rosemary Green')
        ->fill(fieldLabelled('Email Address'), 'rosemary@example.com')
        ->fill(fieldLabelled('Password'), 'botanical-secret-42')
        ->fill(fieldLabelled('Confirm Password'), 'botanical-secret-42')
        ->click(buttonNamed('Create Account'))
        ->assertPathIs('/')
        ->navigate(route('account.orders.index'))
        ->assertSee($order->number)
        ->assertNoJavaScriptErrors();

    expect($order->fresh()->user_id)->toBe(User::query()->sole()->id);
});

it('shows the storefront pages without JavaScript errors', function () {
    visit([
        route('home'),
        route('products.index'),
        route('products.show', $this->product),
        route('cart.index'),
    ])->assertNoJavaScriptErrors();
});

it('opens the bag under its button and closes it again with Escape', function () {
    visit(route('products.show', $this->product))
        ->click(buttonNamed('Add to bag'))
        ->assertVisible('#mini-bag')
        ->assertSeeIn('#mini-bag', 'Rosehip Renewal Serum')
        ->keys('#mini-bag', 'Escape')
        ->assertMissing('#mini-bag')
        ->click(buttonNamed('Shopping bag'))
        ->assertVisible('#mini-bag')
        ->click(buttonNamed('Shopping bag'))
        ->assertMissing('#mini-bag')
        ->assertNoJavaScriptErrors();
});
