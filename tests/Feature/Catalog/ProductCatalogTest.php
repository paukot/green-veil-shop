<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Effect;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SkinType;
use Inertia\Testing\AssertableInertia as Assert;

describe('Product Catalog Index', function () {
    it('renders catalog index with active products and default pagination', function () {
        $category = Category::factory()->create(['name' => 'Botanical Serums']);
        Product::factory()->count(15)->withCategory($category)->create(['is_active' => true]);

        $response = $this->get(route('products.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 12)
            ->where('products.total', 15)
            ->has('filters')
            ->missing('categories')
            ->missing('facets')
            ->loadDeferredProps('sidebar', fn (Assert $reload) => $reload
                ->has('categories', 1)
                ->where('categories.0.name', 'Botanical Serums')
                ->has('facets.brands')
            )
        );
    });

    it('does not display inactive products in the catalog', function () {
        Product::factory()->withDefaultVariant(['price_cents' => 4500])->create(['name' => 'Active Pure Cream', 'is_active' => true]);

        Product::factory()->inactive()->withDefaultVariant(['price_cents' => 99900])->create(['name' => 'Secret Inactive Oil']);

        $response = $this->get(route('products.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Active Pure Cream')
        );
    });

    it('filters products by category parameter', function () {
        $skincare = Category::factory()->create(['name' => 'Skincare', 'slug' => 'skincare']);
        $bodycare = Category::factory()->create(['name' => 'Bodycare', 'slug' => 'bodycare']);

        Product::factory()->create([
            'category_id' => $skincare->id,
            'name' => 'Face Balm',
            'is_active' => true,
        ]);

        Product::factory()->create([
            'category_id' => $bodycare->id,
            'name' => 'Body Butter',
            'is_active' => true,
        ]);

        $response = $this->get(route('products.index', ['category' => 'skincare']));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Face Balm')
        );
    });

    it('filters products by search keyword q', function () {
        Product::factory()->withDefaultVariant(['sku' => 'GV-ROSE-01'])->create(['name' => 'Rose Hydrosol Mist', 'is_active' => true]);
        Product::factory()->withDefaultVariant(['sku' => 'GV-LAV-02'])->create(['name' => 'Lavender Night Balm', 'is_active' => true]);

        commitDatabaseWrites();

        $response = $this->get(route('products.index', ['q' => 'Hydrosol']));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Rose Hydrosol Mist')
            ->where('filters.q', 'Hydrosol')
        );
    });

    it('filters products by price range', function () {
        Product::factory()->withDefaultVariant(['price_cents' => 1500])->create(['name' => 'Affordable Lip Salve', 'is_active' => true]);
        Product::factory()->withDefaultVariant(['price_cents' => 4500])->create(['name' => 'Mid Botanical Serum', 'is_active' => true]);
        Product::factory()->withDefaultVariant(['price_cents' => 12000])->create(['name' => 'Luxury Gold Elixir', 'is_active' => true]);

        $response = $this->get(route('products.index', ['min_price' => 20, 'max_price' => 60]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Mid Botanical Serum')
        );
    });

    it('filters products by in_stock availability', function () {
        Product::factory()->withDefaultVariant(['stock_quantity' => 10, 'track_inventory' => true])->create(['name' => 'In Stock Toner', 'is_active' => true]);
        Product::factory()->withDefaultVariant(['stock_quantity' => 0, 'track_inventory' => true])->create(['name' => 'Sold Out Toner', 'is_active' => true]);

        $response = $this->get(route('products.index', ['in_stock' => 'true']));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'In Stock Toner')
        );
    });

    it('sorts products by price ascending, descending, and newest', function () {
        Product::factory()->withDefaultVariant(['price_cents' => 1000])->create(['name' => 'Item A', 'created_at' => now()->subDays(2), 'is_active' => true]);
        Product::factory()->withDefaultVariant(['price_cents' => 5000])->create(['name' => 'Item B', 'created_at' => now()->subDay(), 'is_active' => true]);
        Product::factory()->withDefaultVariant(['price_cents' => 3000])->create(['name' => 'Item C', 'created_at' => now(), 'is_active' => true]);

        // Price asc
        $respAsc = $this->get(route('products.index', ['sort' => 'price_asc']));
        $respAsc->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.name', 'Item A')
            ->where('products.data.1.name', 'Item C')
            ->where('products.data.2.name', 'Item B')
        );

        // Price desc
        $respDesc = $this->get(route('products.index', ['sort' => 'price_desc']));
        $respDesc->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.name', 'Item B')
            ->where('products.data.1.name', 'Item C')
            ->where('products.data.2.name', 'Item A')
        );

        // Newest
        $respNew = $this->get(route('products.index', ['sort' => 'newest']));
        $respNew->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.name', 'Item C')
            ->where('products.data.1.name', 'Item B')
            ->where('products.data.2.name', 'Item A')
        );
    });

    it('rejects a sort order it does not offer', function () {
        $this->get(route('products.index', ['sort' => 'random()']))
            ->assertSessionHasErrors('sort');
    });

    it('filters products by skin type and effect tags', function () {
        $skinType = SkinType::create(['name' => 'Sensitive', 'slug' => 'sensitive']);
        $effect = Effect::create(['name' => 'Hydrating', 'slug' => 'hydrating']);

        $matchingProduct = Product::factory()->create(['name' => 'Sensitive Hydrating Gel', 'is_active' => true]);
        $matchingProduct->skinTypes()->attach($skinType);
        $matchingProduct->effects()->attach($effect);

        Product::factory()->create(['name' => 'Oily Clarifying Serum', 'is_active' => true]);

        $response = $this->get(route('products.index', [
            'skin_types' => 'sensitive',
            'effects' => 'hydrating',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Sensitive Hydrating Gel')
        );
    });
});

describe('Product Live Search', function () {
    it('returns matching active products and categories for search query', function () {
        $category = Category::factory()->create(['name' => 'Elixirs', 'slug' => 'elixirs']);
        $product = Product::factory()->withCategory($category)->create([
            'name' => 'Rosehip Radiance Elixir',
            'is_active' => true,
        ]);
        Product::factory()->create([
            'name' => 'Inactive Elixir',
            'is_active' => false,
        ]);

        commitDatabaseWrites();

        $response = $this->getJson(route('products.search', ['q' => 'Elixir']));

        $response->assertOk()
            ->assertJsonPath('total_matches', 1)
            ->assertJsonPath('products.0.id', $product->id)
            ->assertJsonPath('products.0.name', 'Rosehip Radiance Elixir')
            ->assertJsonCount(1, 'products');
    });

    it('returns empty result when query is under 2 characters', function () {
        Product::factory()->create(['name' => 'Rosehip Oil', 'is_active' => true]);

        $response = $this->getJson(route('products.search', ['q' => 'R']));

        $response->assertOk()
            ->assertJson([
                'products' => [],
                'categories' => [],
                'total_matches' => 0,
            ]);
    });

    it('reloads only the product list when a filter changes', function () {
        Product::factory()->count(2)->create(['is_active' => true]);

        $this->get(route('products.index', ['in_stock' => 1]))
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly(['products', 'filters'], fn (Assert $reload) => $reload
                    ->has('products.data', 2)
                    ->where('filters.in_stock', true)
                    ->missing('facets')
                    ->missing('categories')
                )
            );
    });

    it('lists products from their cheapest variant and offers quick add only when there is nothing to choose', function () {
        $single = Product::factory()->price(12.00)->create(['name' => 'A Single Balm', 'sort_order' => 1]);
        $shades = Product::factory()->price(30.00)->create(['name' => 'B Shade Lipstick', 'sort_order' => 2]);
        ProductVariant::factory()->for($shades)->price(24.00)->create();

        $this->get(route('products.index', ['sort' => 'name_asc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.name', 'A Single Balm')
                ->where('products.data.0.price.cents', 1200)
                ->where('products.data.0.has_price_range', false)
                ->where('products.data.0.quick_add_variant.id', defaultVariant($single)->id)
                ->where('products.data.1.price.cents', 2400)
                ->where('products.data.1.has_price_range', true)
                ->where('products.data.1.variants_count', 2)
                ->where('products.data.1.quick_add_variant', null)
            );
    });

    it('filters and sorts by the cheapest variant price', function () {
        Product::factory()->price(80.00)->create(['name' => 'Pricey']);
        $ranged = Product::factory()->price(90.00)->create(['name' => 'Ranged']);
        ProductVariant::factory()->for($ranged)->price(15.00)->create();

        $this->get(route('products.index', ['max_price' => 20]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Ranged')
            );
    });
});
