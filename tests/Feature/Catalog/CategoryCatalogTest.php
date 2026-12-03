<?php

declare(strict_types=1);

use App\Models\Brand;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Effect;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\SkinType;
use Inertia\Testing\AssertableInertia as Assert;

describe('Category Catalog', function () {
    it('renders category catalog page with active products and breadcrumbs', function () {
        $category = Category::factory()->create([
            'name' => 'Botanical Toners',
            'slug' => 'botanical-toners',
        ]);

        Product::factory()->count(3)->withCategory($category)->create();

        $response = $this->get(route('categories.show', $category->slug));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Category')
            ->where('category.name', 'Botanical Toners')
            ->has('products.data', 3)
            ->has('breadcrumbs')
            ->has('filters')
        );
    });

    it('aborts with 404 when category is inactive', function () {
        $category = Category::factory()->inactive()->create(['slug' => 'secret-category']);

        $response = $this->get(route('categories.show', $category->slug));

        $response->assertNotFound();
    });

    it('aggregates products from parent category and all active child categories', function () {
        $parent = Category::factory()->create(['name' => 'Skincare']);
        $childA = Category::factory()->asChildOf($parent)->create(['name' => 'Cleansers']);
        $childB = Category::factory()->asChildOf($parent)->create(['name' => 'Moisturizers']);

        Product::factory()->withCategory($parent)->create(['name' => 'Universal Botanical Mist']);
        Product::factory()->withCategory($childA)->create(['name' => 'Gentle Foam Cleanser']);
        Product::factory()->withCategory($childB)->create(['name' => 'Hydrating Day Cream']);

        $unrelatedCategory = Category::factory()->create();
        Product::factory()->withCategory($unrelatedCategory)->create(['name' => 'Bath Salts']);

        $response = $this->get(route('categories.show', $parent->slug));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Category')
            ->has('products.data', 3)
            ->where('products.data.0.name', fn ($name) => in_array($name, [
                'Universal Botanical Mist',
                'Gentle Foam Cleanser',
                'Hydrating Day Cream',
            ]))
        );
    });

    it('excludes inactive child categories and inactive products', function () {
        $parent = Category::factory()->create(['name' => 'Haircare']);
        $activeChild = Category::factory()->asChildOf($parent)->create(['name' => 'Shampoos']);
        $inactiveChild = Category::factory()->asChildOf($parent)->inactive()->create(['name' => 'Secret Formulas']);

        Product::factory()->withCategory($activeChild)->create(['name' => 'Nettle Shampoo']);
        Product::factory()->withCategory($activeChild)->inactive()->create(['name' => 'Discontinued Wash']);
        Product::factory()->withCategory($inactiveChild)->create(['name' => 'Draft Product']);

        $response = $this->get(route('categories.show', $parent->slug));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Category')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Nettle Shampoo')
        );
    });

    it('loads category-scoped facets after the first paint', function () {
        $category = Category::factory()->create(['slug' => 'serums', 'name' => 'Botanical Serums']);
        $otherCategory = Category::factory()->create(['slug' => 'creams', 'name' => 'Day Creams']);

        $brandA = Brand::factory()->create(['name' => 'Apothecary Lab', 'slug' => 'apothecary-lab']);
        $brandB = Brand::factory()->create(['name' => 'Nordic Flora', 'slug' => 'nordic-flora']);

        Product::factory()->withCategory($category)->withDefaultVariant(['price_cents' => 2850])->create([
            'brand_id' => $brandA->id,
            'classification' => 'dermocosmetic',
            'formula_type' => 'serum',
            'spf' => 'SPF 30',
            'manufactured_in' => 'FR',
            'is_active' => true,
        ]);

        Product::factory()->withCategory($otherCategory)->withDefaultVariant(['price_cents' => 9500])->create(['brand_id' => $brandB->id, 'classification' => 'luxury', 'is_active' => true]);

        $response = $this->get(route('categories.show', $category->slug));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Category')
            ->has('filters')
            ->missing('facets')
            ->loadDeferredProps('sidebar', fn (Assert $reload) => $reload
                ->has('facets.brands', 1)
                ->where('facets.brands.0.slug', 'apothecary-lab')
                ->where('facets.brands.0.products_count', 1)
            )
        );
    });

    it('filters category products by multiple relational facets simultaneously', function () {
        $category = Category::factory()->create();

        $drySkin = SkinType::create(['name' => 'Dry Skin', 'slug' => 'dry', 'sort_order' => 1]);
        $sensitiveSkin = SkinType::create(['name' => 'Sensitive Skin', 'slug' => 'sensitive', 'sort_order' => 2]);
        $oilySkin = SkinType::create(['name' => 'Oily Skin', 'slug' => 'oily', 'sort_order' => 3]);

        $hydratingEffect = Effect::create(['name' => 'Hydrating', 'slug' => 'hydrating', 'sort_order' => 1]);
        $mattifyingEffect = Effect::create(['name' => 'Mattifying', 'slug' => 'mattifying', 'sort_order' => 2]);

        $hyaluronic = Ingredient::create(['name' => 'Hyaluronic Acid', 'slug' => 'hyaluronic-acid', 'sort_order' => 1]);
        $veganClaim = Claim::create(['name' => 'Vegan', 'slug' => 'vegan', 'sort_order' => 1]);

        $matching = Product::factory()->withCategory($category)->create(['name' => 'Deep Moisture Elixir']);
        $matching->skinTypes()->attach([$drySkin->id, $sensitiveSkin->id]);
        $matching->effects()->attach($hydratingEffect->id);
        $matching->ingredients()->attach($hyaluronic->id);
        $matching->claims()->attach($veganClaim->id);

        $nonMatching = Product::factory()->withCategory($category)->create(['name' => 'Pore Refining Tonic']);
        $nonMatching->skinTypes()->attach($oilySkin->id);
        $nonMatching->effects()->attach($mattifyingEffect->id);

        $response = $this->get(route('categories.show', [
            'category' => $category->slug,
            'skin_types' => 'dry',
            'effects' => 'hydrating',
            'ingredients' => 'hyaluronic-acid',
            'claims' => 'vegan',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Category')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Deep Moisture Elixir')
        );
    });

    it('filters category products by scalar cosmetic attributes', function () {
        $category = Category::factory()->create();

        Product::factory()->withCategory($category)->create([
            'name' => 'Mineral Sun Essence',
            'classification' => 'dermocosmetic',
            'formula_type' => 'fluid',
            'gender' => 'unisex',
            'spf' => 'SPF 50+',
            'manufactured_in' => 'KR',
        ]);

        Product::factory()->withCategory($category)->create([
            'name' => 'Botanical Night Balm',
            'classification' => 'natural',
            'formula_type' => 'balm',
            'gender' => 'women',
            'spf' => null,
            'manufactured_in' => 'FR',
        ]);

        $response = $this->get(route('categories.show', [
            'category' => $category->slug,
            'spf' => 'SPF 50+',
            'manufactured_in' => 'KR',
            'classification' => 'dermocosmetic',
            'formula_type' => 'fluid',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Category')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Mineral Sun Essence')
        );
    });

    it('reloads only the product list when paging', function () {
        $category = Category::factory()->create(['is_active' => true]);
        Product::factory()->count(13)->create([
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $response = $this->get(route('categories.show', ['category' => $category->slug, 'page' => 2]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Category')
            ->reloadOnly(['products', 'filters'], fn (Assert $reload) => $reload
                ->has('products.data', 1)
                ->missing('facets')
                ->missing('breadcrumbs')
            )
        );
    });
});
