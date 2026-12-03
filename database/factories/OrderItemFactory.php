<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => null,
            'product_variant_id' => null,
            'product_name' => $this->faker->words(3, true),
            'variant_name' => '50 ml',
            'sku' => 'GV-'.strtoupper($this->faker->bothify('??-####')),
            'product_image' => 'products/'.fake()->uuid().'.jpg',
            'unit_price_cents' => 2500,
            'quantity' => 2,
            'line_total_cents' => 5000,
        ];
    }

    /** A line for the product's default variant at its current price. */
    public function forProduct(Product $product, int $quantity = 1): static
    {
        $variant = $product->purchasableVariant() ?? ProductVariant::factory()->for($product)->create();

        return $this->forVariant($variant, $quantity);
    }

    public function forVariant(ProductVariant $variant, int $quantity = 1): static
    {
        return $this->state(fn () => [
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name ?? $variant->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
            'product_image' => $variant->product?->main_image,
            'unit_price_cents' => $variant->price_cents,
            'quantity' => $quantity,
            'line_total_cents' => $variant->price_cents * $quantity,
        ]);
    }

    /** Unit price in major units (euros). */
    public function unitPrice(float $price): static
    {
        return $this->state(fn (array $attributes) => [
            'unit_price_cents' => (int) round($price * 100),
            'line_total_cents' => (int) round($price * 100) * (int) ($attributes['quantity'] ?? 1),
        ]);
    }

    public function quantity(int $quantity): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => $quantity,
            'line_total_cents' => (int) ($attributes['unit_price_cents'] ?? 2500) * $quantity,
        ]);
    }
}
