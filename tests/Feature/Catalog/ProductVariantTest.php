<?php

declare(strict_types=1);

use App\Models\Product;
use App\Models\ProductVariant;

describe('Product variants', function () {
    it('keeps the product "from" price at its cheapest active variant', function () {
        $product = Product::factory()->price(30.00)->create();
        $cheaper = ProductVariant::factory()->for($product)->price(25.00)->create();

        expect($product->fresh()->min_price_cents)->toBe(2500);

        $cheaper->update(['is_active' => false]);
        expect($product->fresh()->min_price_cents)->toBe(3000);

        defaultVariant($product)->update(['price_cents' => 2800]);
        expect($product->fresh()->min_price_cents)->toBe(2800);

        defaultVariant($product)->delete();
        expect($product->fresh()->min_price_cents)->toBeNull();
    });

    it('allows only one default variant per product', function () {
        $product = Product::factory()->create();
        $original = defaultVariant($product);

        $newDefault = ProductVariant::factory()->for($product)->create(['is_default' => true]);

        expect($original->fresh()->is_default)->toBeFalse()
            ->and($newDefault->fresh()->is_default)->toBeTrue()
            ->and($product->purchasableVariant()?->id)->toBe($newDefault->id);
    });

    it('treats a product as in stock while any active variant can be bought', function () {
        $product = Product::factory()->outOfStock()->create();
        expect($product->isInStock())->toBeFalse();

        ProductVariant::factory()->for($product)->inStock(3)->create();

        expect($product->fresh()->isInStock())->toBeTrue();
    });

    it('prices the EU unit price from the variant', function () {
        $product = Product::factory()->price(30.79)->create(['volume' => 7.2, 'unit' => 'ml', 'unit_price_base_amount' => 100]);

        expect($product->formattedUnitPrice())->toBe('€427.64 / 100 ml');
    });
});
