<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Product;
use App\Models\User;

test('shared inertia props include navigation, cart, favourites and flash', function () {
    Category::factory()->create([
        'name' => 'Skincare',
        'slug' => 'skincare',
        'is_active' => true,
        'parent_id' => null,
    ]);

    $product = Product::factory()->price(15.00)->create();

    $response = $this->withSession([
        'cart' => [defaultVariant($product)->id => 2],
        'favourites' => [1, 2],
        'success' => 'Item added',
    ])->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('navigation')
        ->where('cart.count', 2)
        ->where('cart.subtotal.cents', 3000)
        ->where('favourites', [1, 2])
        ->where('flash.success', 'Item added')
        ->where('auth.user', null)
    );
});

test('shared auth user does not expose sensitive admin or password fields', function () {
    $user = User::factory()->create([
        'name' => 'Test Admin',
        'email' => 'admin_test@example.com',
    ]);

    $response = $this->actingAs($user)->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('auth.user.name', 'Test Admin')
        ->where('auth.user.email', 'admin_test@example.com')
        ->missing('auth.user.password')
        ->missing('auth.user.is_admin')
    );
});

test('shared demo props carry the notice, test card and reset time only in demo mode', function () {
    config(['demo.enabled' => true, 'demo.notice' => 'Custom demo notice for testing', 'demo.reset_enabled' => true, 'demo.reset_at' => '04:15', 'app.timezone' => 'UTC']);

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->where('demo.notice', 'Custom demo notice for testing')
        ->where('demo.test_card.number', '4242 4242 4242 4242')
        ->where('demo.resets', 'Resets nightly at 04:15 UTC')
    );

    config(['demo.reset_enabled' => false]);

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('demo.resets', null));

    config(['demo.enabled' => false]);

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('demo', null));
});

test('the cart badge prices the bag from the catalogue, never from prices stored in the session', function () {
    $product = Product::factory()->price(15.00)->create();

    $this->withSession(['cart' => [defaultVariant($product)->id => ['price' => 0.01, 'quantity' => 2]]])
        ->get('/')
        ->assertInertia(fn ($page) => $page->where('cart.count', 0));

    $this->withSession(['cart' => [defaultVariant($product)->id => 2]])
        ->get('/')
        ->assertInertia(fn ($page) => $page->where('cart.subtotal.cents', 3000));
});
