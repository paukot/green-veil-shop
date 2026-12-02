<?php

declare(strict_types=1);

use App\Models\CartItem;
use App\Models\DeliveryOption;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('Cart Page', function () {
    it('renders empty cart page with default thresholds and delivery options', function () {
        DeliveryOption::factory()->standard()->create(['price_cents' => 499, 'free_threshold_cents' => 5000]);

        $response = $this->get(route('cart.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->has('items', 0)
            ->where('summary.count', 0)
            ->where('summary.subtotal.cents', 0)
            ->where('summary.free_shipping_threshold.cents', 5000)
            ->where('summary.amount_until_free_shipping.cents', 5000)
            ->where('summary.qualifies_for_free_shipping', false)
            ->has('deliveryOptions', 1)
        );
    });

    it('renders guest cart from session with computed free shipping threshold and delivery options', function () {
        $product = Product::factory()->price(20.00)->create(['name' => 'Rose Face Mist']);
        DeliveryOption::factory()->standard()->create(['price_cents' => 499, 'free_threshold_cents' => 5000]);

        $sessionCart = [
            'cart' => [
                defaultVariant($product)->id => 2,
            ],
        ];

        $response = $this->withSession($sessionCart)->get(route('cart.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->has('items', 1)
            ->where('items.0.variant_id', defaultVariant($product)->id)
            ->where('items.0.product_id', $product->id)
            ->where('items.0.name', 'Rose Face Mist')
            ->where('items.0.quantity', 2)
            ->where('items.0.line_total.cents', 4000)
            ->where('summary.count', 2)
            ->where('summary.subtotal.cents', 4000)
            ->where('summary.free_shipping_threshold.cents', 5000)
            ->where('summary.amount_until_free_shipping.cents', 1000)
            ->where('summary.qualifies_for_free_shipping', false)
            ->has('deliveryOptions', 1)
            ->where('deliveryOptions.0.is_free', false)
        );
    });

    it('renders authenticated user cart from database records', function () {
        $user = User::factory()->create();
        $product = Product::factory()->price(30.00)->create(['name' => 'Botanical Night Oil']);
        CartItem::factory()->forUser($user)->forProduct($product, 2)->create();

        $response = actingAsCustomer($user)->get(route('cart.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->has('items', 1)
            ->where('items.0.name', 'Botanical Night Oil')
            ->where('items.0.quantity', 2)
            ->where('items.0.line_total.cents', 6000)
            ->where('summary.count', 2)
            ->where('summary.subtotal.cents', 6000)
        );
    });

    it('identifies free shipping qualification when subtotal meets threshold', function () {
        $product = Product::factory()->price(65.00)->create();
        DeliveryOption::factory()->standard()->create(['price_cents' => 499, 'free_threshold_cents' => 5000]);

        $sessionCart = [
            'cart' => [
                defaultVariant($product)->id => 1,
            ],
        ];

        $response = $this->withSession($sessionCart)->get(route('cart.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->where('summary.subtotal.cents', 6500)
            ->where('summary.amount_until_free_shipping.cents', 0)
            ->where('summary.qualifies_for_free_shipping', true)
            ->where('deliveryOptions.0.is_free', true)
        );
    });

    it('shows the automatic promotion that checkout will apply', function () {
        $product = Product::factory()->price(20.00)->create();
        $promotion = Promotion::factory()->automatic()->percentage(10)->create(['applies_to_all_products' => true]);

        $response = $this->withSession(['cart' => [
            defaultVariant($product)->id => 2,
        ]])->get(route('cart.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->where('appliedPromotion.id', $promotion->id)
            ->where('summary.discount.cents', 400)
            ->where('summary.total.cents', 3600)
        );
    });
});
