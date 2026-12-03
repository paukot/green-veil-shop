<?php

declare(strict_types=1);

use App\Models\Favourite;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('Favourites listing', function () {
    describe('index', function () {
        it('renders empty favourites page when guest has no favourites', function () {
            $response = $this->get(route('favourites.index'));

            $response->assertOk();
            $response->assertInertia(fn (Assert $page) => $page
                ->component('Favourites/Index')
                ->has('products', 0)
            );
        });

        it('renders guest favourites from session', function () {
            $product = Product::factory()->create(['name' => 'Botanical Essence', 'is_active' => true]);

            $response = $this->withSession(['favourites' => [$product->id]])->get(route('favourites.index'));

            $response->assertOk();
            $response->assertInertia(fn (Assert $page) => $page
                ->component('Favourites/Index')
                ->has('products', 1)
                ->where('products.0.id', $product->id)
                ->where('products.0.name', 'Botanical Essence')
            );
        });

        it('renders authenticated user favourites from database', function () {
            $user = User::factory()->create();
            $product = Product::factory()->create(['name' => 'Rosehip Facial Oil', 'is_active' => true]);
            Favourite::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
            ]);

            $response = actingAsCustomer($user)->get(route('favourites.index'));

            $response->assertOk();
            $response->assertInertia(fn (Assert $page) => $page
                ->component('Favourites/Index')
                ->has('products', 1)
                ->where('products.0.id', $product->id)
                ->where('products.0.name', 'Rosehip Facial Oil')
            );
        });

        it('sends the old account wishlist address to the wishlist', function () {
            $this->get('/account/saved-rituals')
                ->assertStatus(301)
                ->assertRedirect(route('favourites.index'));
        });
    });
});
