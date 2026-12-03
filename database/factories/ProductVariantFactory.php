<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    public function definition(): array
    {
        $priceCents = fake()->numberBetween(500, 8000);

        return [
            'product_id' => Product::factory(),
            'name' => fake()->colorName(),
            'variant_type' => 'color',
            'color_hex' => fake()->hexColor(),
            'sku' => fake()->unique()->bothify('VAR-####-??'),
            'barcode' => fake()->ean13(),
            'price_cents' => $priceCents,
            'compare_at_price_cents' => fake()->boolean(40) ? (int) round($priceCents * 1.25) : null,
            'stock_quantity' => fake()->numberBetween(5, 50),
            'track_inventory' => true,
            'is_active' => true,
            'is_default' => false,
            'image' => null,
            'sort_order' => 0,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => [
            'is_default' => true,
        ]);
    }

    /** Price in major units (euros). */
    public function price(float $amount): static
    {
        return $this->state(fn () => ['price_cents' => (int) round($amount * 100)]);
    }

    public function inStock(int $quantity = 10): static
    {
        return $this->state(fn () => ['stock_quantity' => $quantity, 'track_inventory' => true]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock_quantity' => 0, 'track_inventory' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    public function size(string $volume = '50ml'): static
    {
        return $this->state(fn () => [
            'name' => $volume,
            'variant_type' => 'size',
            'color_hex' => null,
        ]);
    }

    public function scent(string $scent = 'Rose & Honey'): static
    {
        return $this->state(fn () => [
            'name' => $scent,
            'variant_type' => 'scent',
            'color_hex' => null,
        ]);
    }
}
