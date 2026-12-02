<?php

declare(strict_types=1);

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;

describe('Cart Item Operations', function () {
    describe('store', function () {
        it('validates variant_id and quantity on store', function () {
            $this->post(route('cart.items.store'), [])->assertSessionHasErrors(['variant_id']);

            $this->post(route('cart.items.store'), ['variant_id' => 999999, 'quantity' => 1])
                ->assertSessionHasErrors(['variant_id']);

            $variant = defaultVariant(Product::factory()->create());

            $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 0])
                ->assertSessionHasErrors(['quantity']);
        });

        it('rejects adding inactive or out-of-stock products', function () {
            $inactive = defaultVariant(Product::factory()->inactive()->create());
            $outOfStock = defaultVariant(Product::factory()->outOfStock()->create());

            $this->post(route('cart.items.store'), ['variant_id' => $inactive->id, 'quantity' => 1])
                ->assertSessionHasErrors('variant_id');

            $this->post(route('cart.items.store'), ['variant_id' => $outOfStock->id, 'quantity' => 1])
                ->assertSessionHasErrors('variant_id');
        });

        it('adds a variant to the guest session cart and increments quantity on repeat addition', function () {
            $variant = defaultVariant(Product::factory()->inStock(10)->create());

            $response = $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2]);

            $response->assertSessionHasNoErrors();
            $response->assertRedirect();
            $response->assertSessionHas("cart.{$variant->id}", 2);

            $this->withSession(['cart' => session('cart')])
                ->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 3])
                ->assertSessionHasNoErrors()
                ->assertSessionHas("cart.{$variant->id}", 5);
        });

        it('adds a variant to the customer database cart and increments on repeat', function () {
            $user = User::factory()->create();
            $variant = defaultVariant(Product::factory()->inStock(10)->create());

            actingAsCustomer($user)->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 2])
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);

            actingAsCustomer($user)->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 3])
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('cart_items', ['user_id' => $user->id, 'product_variant_id' => $variant->id, 'quantity' => 5]);
        });

        it('keeps sibling variants of one product as separate lines', function () {
            $user = User::factory()->create();
            $product = Product::factory()->withVariants(2)->create();
            [$first, $second] = $product->variants->all();

            actingAsCustomer($user)->post(route('cart.items.store'), ['variant_id' => $first->id, 'quantity' => 1]);
            actingAsCustomer($user)->post(route('cart.items.store'), ['variant_id' => $second->id, 'quantity' => 2]);

            expect(CartItem::query()->where('user_id', $user->id)->pluck('quantity', 'product_variant_id')->all())
                ->toBe([$first->id => 1, $second->id => 2]);
        });

        it('rejects adding quantity that exceeds available inventory', function () {
            $variant = defaultVariant(Product::factory()->inStock(3)->create());

            $this->post(route('cart.items.store'), ['variant_id' => $variant->id, 'quantity' => 5])
                ->assertSessionHasErrors('quantity');
        });
    });

    describe('update', function () {
        it('validates quantity on update', function () {
            $variant = defaultVariant(Product::factory()->create());

            $this->patch(route('cart.items.update', $variant->id), ['quantity' => 0])
                ->assertSessionHasErrors('quantity');
        });

        it('updates item quantity in guest session cart', function () {
            $variant = defaultVariant(Product::factory()->inStock(10)->create());

            $this->withSession(['cart' => [$variant->id => 2]])
                ->patch(route('cart.items.update', $variant->id), ['quantity' => 4])
                ->assertSessionHasNoErrors()
                ->assertSessionHas("cart.{$variant->id}", 4);
        });

        it('returns 404 when guest updates item not in session cart', function () {
            $this->patch(route('cart.items.update', 888888), ['quantity' => 2])->assertNotFound();
        });

        it('updates item quantity for authenticated user in database', function () {
            $user = User::factory()->create();
            $product = Product::factory()->inStock(10)->create();
            $item = CartItem::factory()->forUser($user)->forProduct($product, 2)->create();

            actingAsCustomer($user)->patch(route('cart.items.update', $item->product_variant_id), ['quantity' => 5])
                ->assertSessionHasNoErrors();

            expect($item->fresh()->quantity)->toBe(5);
        });

        it('cannot reach another customer cart line', function () {
            $userA = User::factory()->create();
            $userB = User::factory()->create();
            $item = CartItem::factory()->forUser($userA)->forProduct(Product::factory()->create(), 1)->create();

            actingAsCustomer($userB)->patch(route('cart.items.update', $item->product_variant_id), ['quantity' => 3])
                ->assertNotFound();

            expect($item->fresh()->quantity)->toBe(1);
        });

        it('rejects updating quantity beyond available inventory stock', function () {
            $user = User::factory()->create();
            $item = CartItem::factory()->forUser($user)->forProduct(Product::factory()->inStock(4)->create(), 2)->create();

            actingAsCustomer($user)->patch(route('cart.items.update', $item->product_variant_id), ['quantity' => 10])
                ->assertSessionHasErrors('quantity');

            expect($item->fresh()->quantity)->toBe(2);
        });
    });

    describe('destroy', function () {
        it('removes item from guest session cart', function () {
            $variant = defaultVariant(Product::factory()->create());

            $this->withSession(['cart' => [$variant->id => 2]])
                ->delete(route('cart.items.destroy', $variant->id))
                ->assertSessionHasNoErrors()
                ->assertSessionMissing("cart.{$variant->id}");
        });

        it('deletes cart item from database for authenticated user', function () {
            $user = User::factory()->create();
            $item = CartItem::factory()->forUser($user)->forProduct(Product::factory()->create(), 2)->create();

            actingAsCustomer($user)->delete(route('cart.items.destroy', $item->product_variant_id))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
        });

        it('leaves another customer cart line untouched', function () {
            $userA = User::factory()->create();
            $userB = User::factory()->create();
            $item = CartItem::factory()->forUser($userA)->forProduct(Product::factory()->create(), 1)->create();

            actingAsCustomer($userB)->delete(route('cart.items.destroy', $item->product_variant_id));

            $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
        });
    });
});
