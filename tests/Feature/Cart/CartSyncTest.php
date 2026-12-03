<?php

declare(strict_types=1);

use App\Models\CartItem;
use App\Models\DeliveryOption;
use App\Models\Product;
use App\Models\User;

beforeEach(function () {
    DeliveryOption::factory()->create([
        'name' => 'Standard Botanical Delivery',
        'code' => 'standard',
        'price_cents' => 495,
        'free_threshold_cents' => 5000,
        'is_active' => true,
    ]);
});

test('guest can sync cart items and receive reconciled summary and delivery options', function () {
    $productA = Product::factory()->withDefaultVariant(['price_cents' => 2000, 'stock_quantity' => 10])->create(['is_active' => true]);
    $productB = Product::factory()->withDefaultVariant(['price_cents' => 3500, 'stock_quantity' => 10])->create(['is_active' => true]);

    $response = $this->postJson(route('cart.sync'), [
        'items' => [
            ['variant_id' => defaultVariant($productA)->id, 'quantity' => 1],
            ['variant_id' => defaultVariant($productB)->id, 'quantity' => 1],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('summary.count', 2)
        ->assertJsonPath('summary.subtotal.cents', 5500)
        ->assertJsonPath('summary.qualifies_for_free_shipping', true)
        ->assertJsonCount(2, 'items');

    // Guest session contains the synced items
    $sessionCart = session('cart');
    expect($sessionCart)->toBe([defaultVariant($productA)->id => 1, defaultVariant($productB)->id => 1]);
});

test('authenticated user syncs cart items directly to database table', function () {
    $user = User::factory()->create();
    $productA = Product::factory()->withDefaultVariant(['price_cents' => 1500, 'stock_quantity' => 10])->create(['is_active' => true]);
    $productB = Product::factory()->withDefaultVariant(['price_cents' => 2500, 'stock_quantity' => 5])->create(['is_active' => true]);

    // Pre-existing item that should be removed if omitted
    CartItem::factory()->forUser($user)->forProduct(Product::factory()->create())->create();

    $response = $this->actingAs($user)->postJson(route('cart.sync'), [
        'items' => [
            ['variant_id' => defaultVariant($productA)->id, 'quantity' => 2],
            ['variant_id' => defaultVariant($productB)->id, 'quantity' => 1],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('summary.count', 3)
        ->assertJsonPath('summary.subtotal.cents', 5500);

    $this->assertDatabaseHas('cart_items', [
        'user_id' => $user->id,
        'product_variant_id' => defaultVariant($productA)->id,
        'quantity' => 2,
    ]);
    $this->assertDatabaseHas('cart_items', [
        'user_id' => $user->id,
        'product_variant_id' => defaultVariant($productB)->id,
        'quantity' => 1,
    ]);
});

test('sync caps quantity when stock is limited and returns warnings', function () {
    $product = Product::factory()->withDefaultVariant(['stock_quantity' => 3, 'track_inventory' => true])->create(['name' => 'Rare Orchid Mist', 'is_active' => true]);

    $response = $this->postJson(route('cart.sync'), [
        'items' => [
            ['variant_id' => defaultVariant($product)->id, 'quantity' => 10],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('summary.count', 3)
        ->assertJsonPath('items.0.quantity', 3);

    $warnings = $response->json('warnings');
    expect($warnings)->toHaveCount(1)
        ->and($warnings[0])->toContain('Rare Orchid Mist quantity was adjusted to 3 available');
});

test('sync removes out of stock and inactive products', function () {
    $inStock = Product::factory()->withDefaultVariant(['price_cents' => 2000, 'stock_quantity' => 5, 'track_inventory' => true])->create(['is_active' => true]);
    $outOfStock = Product::factory()->withDefaultVariant(['price_cents' => 3000, 'stock_quantity' => 0, 'track_inventory' => true])->create(['is_active' => true]);
    $inactive = Product::factory()->withDefaultVariant(['price_cents' => 4000])->create(['is_active' => false]);

    $response = $this->postJson(route('cart.sync'), [
        'items' => [
            ['variant_id' => defaultVariant($inStock)->id, 'quantity' => 1],
            ['variant_id' => defaultVariant($outOfStock)->id, 'quantity' => 1],
            ['variant_id' => defaultVariant($inactive)->id, 'quantity' => 1],
        ],
    ]);

    $response->assertOk()
        ->assertJsonPath('summary.count', 1)
        ->assertJsonCount(1, 'items');

    expect($response->json('warnings'))->toHaveCount(2);
});

test('sync drops variants that no longer exist instead of rejecting the whole bag', function () {
    $product = Product::factory()->create();

    $response = $this->postJson(route('cart.sync'), [
        'items' => [
            ['variant_id' => defaultVariant($product)->id, 'quantity' => 1],
            ['variant_id' => 999999, 'quantity' => 1],
        ],
    ]);

    $response->assertOk()->assertJsonCount(1, 'items');
    expect($response->json('warnings'))->toBe(['Item #999999 is no longer available and was removed from your bag.']);
});

test('sync rejects a quantity below one', function () {
    $this->postJson(route('cart.sync'), [
        'items' => [['variant_id' => defaultVariant(Product::factory()->create())->id, 'quantity' => 0]],
    ])->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
});

test('sync keeps sibling variants of one product as separate lines', function () {
    $user = User::factory()->create();
    [$first, $second] = Product::factory()->withVariants(2)->create()->variants->all();

    actingAsCustomer($user)->postJson(route('cart.sync'), [
        'items' => [
            ['variant_id' => $first->id, 'quantity' => 1],
            ['variant_id' => $second->id, 'quantity' => 2],
        ],
    ])->assertOk();

    expect(CartItem::query()->where('user_id', $user->id)->pluck('quantity', 'product_variant_id')->all())
        ->toBe([$first->id => 1, $second->id => 2]);
});

test('one customer syncing their bag leaves another customer bag untouched', function () {
    $owner = User::factory()->create();
    $line = CartItem::factory()->forUser($owner)->forProduct(Product::factory()->create(), 1)->create();

    actingAsCustomer(User::factory()->create())->postJson(route('cart.sync'), ['items' => []])->assertOk();

    expect($line->fresh()?->quantity)->toBe(1);
});
