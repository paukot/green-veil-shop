<?php

declare(strict_types=1);

use App\Enums\DiscountType;
use App\Models\DeliveryOption;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\Promotion;
use Inertia\Testing\AssertableInertia as Assert;

test('guest can apply valid promotion code to cart', function () {
    $product = Product::factory()->withDefaultVariant(['price_cents' => 5000])->create(['is_active' => true]);

    $promo = Promotion::factory()->create([
        'code' => 'BOTANICAL15',
        'discount_type' => DiscountType::Percentage,
        'discount_value' => 1500,
        'minimum_order_cents' => null,
        'applies_to_all_products' => true,
        'is_active' => true,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addWeek(),
    ]);

    // Put item in guest session cart
    $response = $this->withSession([
        'cart' => [
            defaultVariant($product)->id => 1,
        ],
    ])->postJson(route('cart.promotion.apply'), [
        'code' => 'BOTANICAL15',
    ]);

    $response->assertOk();
    $response->assertJson([
        'applied_promotion' => [
            'id' => $promo->id,
            'code' => 'BOTANICAL15',
            'discount' => ['cents' => 750, 'formatted' => '€7.50'],
        ],
    ]);

    expect(session('applied_promotion_id'))->toBe($promo->id);
});

test('applying new promotion replaces existing one enforcing strictly single promotion', function () {
    $product = Product::factory()->withDefaultVariant(['price_cents' => 10000])->create(['is_active' => true]);

    $promoA = Promotion::factory()->create([
        'name' => 'Offer A',
        'code' => 'OFFERA',
        'discount_type' => DiscountType::Percentage,
        'discount_value' => 1000,
        'is_active' => true,
    ]);

    $promoB = Promotion::factory()->create([
        'name' => 'Offer B',
        'code' => 'OFFERB',
        'discount_type' => DiscountType::FixedAmount,
        'discount_value' => 2500,
        'is_active' => true,
    ]);

    // Initial session with Promo A already applied
    $response = $this->withSession([
        'cart' => [
            defaultVariant($product)->id => 1,
        ],
        'applied_promotion_id' => $promoA->id,
    ])->postJson(route('cart.promotion.apply'), [
        'code' => 'OFFERB',
    ]);

    $response->assertOk();
    $response->assertJson([
        'applied_promotion' => [
            'id' => $promoB->id,
            'code' => 'OFFERB',
            'discount' => ['cents' => 2500],
        ],
    ]);

    // Session must only hold Promo B
    expect(session('applied_promotion_id'))->toBe($promoB->id);
});

test('cannot apply expired or invalid promotion code', function () {
    $product = Product::factory()->withDefaultVariant(['price_cents' => 5000])->create(['is_active' => true]);

    Promotion::factory()->create([
        'code' => 'EXPIRED20',
        'is_active' => true,
        'starts_at' => now()->subMonth(),
        'ends_at' => now()->subDay(),
    ]);

    $response = $this->withSession([
        'cart' => [
            defaultVariant($product)->id => 1,
        ],
    ])->postJson(route('cart.promotion.apply'), [
        'code' => 'EXPIRED20',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['code']);
    expect(session('applied_promotion_id'))->toBeNull();
});

test('cannot apply promotion if subtotal is below minimum order amount', function () {
    $product = Product::factory()->withDefaultVariant(['price_cents' => 2000])->create(['is_active' => true]);

    Promotion::factory()->create([
        'code' => 'MIN50',
        'discount_type' => DiscountType::Percentage,
        'discount_value' => 1000,
        'minimum_order_cents' => 5000,
        'is_active' => true,
    ]);

    $response = $this->withSession([
        'cart' => [
            defaultVariant($product)->id => 1,
        ],
    ])->postJson(route('cart.promotion.apply'), [
        'code' => 'MIN50',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['code']);
    expect(session('applied_promotion_id'))->toBeNull();
});

test('user can remove active promotion from cart', function () {
    $product = Product::factory()->withDefaultVariant(['price_cents' => 5000])->create(['is_active' => true]);

    $promo = Promotion::factory()->create([
        'code' => 'SPRING10',
        'is_active' => true,
    ]);

    $response = $this->withSession([
        'cart' => [
            defaultVariant($product)->id => 1,
        ],
        'applied_promotion_id' => $promo->id,
    ])->deleteJson(route('cart.promotion.remove'));

    $response->assertOk();
    $response->assertJson([
        'applied_promotion' => null,
        'message' => 'Promotion removed from shopping bag.',
    ]);

    expect(session('applied_promotion_id'))->toBeNull();
});

test('cart sync removes promotion and warns user when subtotal drops below minimum order amount', function () {
    $productA = Product::factory()->withDefaultVariant(['price_cents' => 4000])->create(['is_active' => true]);
    $productB = Product::factory()->withDefaultVariant(['price_cents' => 3000])->create(['is_active' => true]);

    $promo = Promotion::factory()->create([
        'name' => 'Threshold Promo',
        'code' => 'THRESHOLD60',
        'discount_type' => DiscountType::Percentage,
        'discount_value' => 1000,
        'minimum_order_cents' => 6000,
        'is_active' => true,
    ]);

    // Cart originally has €70 subtotal and promo applied
    $response = $this->withSession([
        'cart' => [
            defaultVariant($productA)->id => 1,
            defaultVariant($productB)->id => 1,
        ],
        'applied_promotion_id' => $promo->id,
    ])->postJson(route('cart.sync'), [
        // Sync drops productB, new subtotal is only €40
        'items' => [
            ['variant_id' => defaultVariant($productA)->id, 'quantity' => 1],
        ],
    ]);

    $response->assertOk();
    $data = $response->json();

    expect($data['applied_promotion'])->toBeNull();
    expect($data['summary']['discount']['cents'])->toBe(0);
    expect($data['summary']['total']['cents'])->toBe(4000);
    expect($data['warnings'])->toContain("Promotion 'Threshold Promo' was removed because your bag subtotal is below the minimum €60.00.");
    expect(session('applied_promotion_id'))->toBeNull();
});

test('cart page renders applied promotion and available promotions', function () {
    $product = Product::factory()->withDefaultVariant(['price_cents' => 8000])->create(['is_active' => true]);
    $promo = Promotion::factory()->create([
        'name' => 'Summer Glow',
        'code' => 'SUMMER20',
        'discount_type' => DiscountType::Percentage,
        'discount_value' => 2000,
        'is_active' => true,
    ]);

    $this->withSession([
        'cart' => [
            defaultVariant($product)->id => 1,
        ],
        'applied_promotion_id' => $promo->id,
    ])->get(route('cart.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->where('appliedPromotion.id', $promo->id)
            ->where('appliedPromotion.discount.cents', 1600)
            ->where('summary.discount.cents', 1600)
            ->where('summary.total.cents', 6400)
            ->has('availablePromotions')
        );
});

test('checkout page renders applied promotion and reflects discount in summary', function () {
    $delivery = DeliveryOption::factory()->create(['price_cents' => 500]);
    $payment = PaymentOption::factory()->create();
    $product = Product::factory()->withDefaultVariant(['price_cents' => 10000])->create(['is_active' => true]);

    $promo = Promotion::factory()->create([
        'name' => 'VIP Club',
        'code' => 'VIP10',
        'discount_type' => DiscountType::Percentage,
        'discount_value' => 1000,
        'is_active' => true,
    ]);

    $this->withSession([
        'cart' => [
            defaultVariant($product)->id => 1,
        ],
        'applied_promotion_id' => $promo->id,
    ])->get(route('checkout.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Checkout/Index')
            ->where('appliedPromotion.id', $promo->id)
            ->where('appliedPromotion.discount.cents', 1000)
            ->where('summary.discount.cents', 1000)
            ->where('summary.total.cents', 9000)
            ->has('availablePromotions')
        );
});

test('promotion code attempts are throttled after ten per minute', function () {
    foreach (range(1, 10) as $attempt) {
        $this->postJson(route('cart.promotion.apply'), ['code' => "GUESS{$attempt}"]);
    }

    $response = $this->postJson(route('cart.promotion.apply'), ['code' => 'GUESS11']);

    $response->assertTooManyRequests();
});

test('a listed store offer can be applied from its button, which sends the promotion id', function () {
    $product = Product::factory()->price(80.00)->create();
    $promo = Promotion::factory()->percentage(20)->minimumOrder(60)->create(['code' => 'GLOW20']);

    $this->withSession(['cart' => [defaultVariant($product)->id => 1]])
        ->postJson(route('cart.promotion.apply'), ['promotion_id' => $promo->id])
        ->assertOk()
        ->assertJsonPath('applied_promotion.code', 'GLOW20')
        ->assertJsonPath('applied_promotion.discount.cents', 1600);
});
