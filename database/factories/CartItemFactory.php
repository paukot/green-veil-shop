<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CartItem>
 */
class CartItemFactory extends Factory
{
    protected $model = CartItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => 1,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->id,
        ]);
    }

    /** A line for the product's default variant. */
    public function forProduct(Product $product, int $quantity = 1): static
    {
        return $this->state(fn () => [
            'product_variant_id' => $product->purchasableVariant()->id ?? ProductVariant::factory()->for($product),
            'quantity' => $quantity,
        ]);
    }

    public function forVariant(ProductVariant $variant, int $quantity = 1): static
    {
        return $this->state(fn () => [
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
        ]);
    }

    public function quantity(int $quantity): static
    {
        return $this->state(fn () => [
            'quantity' => $quantity,
        ]);
    }
}
