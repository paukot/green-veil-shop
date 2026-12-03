<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    protected $model = Promotion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Botanical Seasonal Welcome',
            'code' => 'BOTANICAL'.$this->faker->unique()->randomNumber(3),
            'discount_type' => DiscountType::Percentage,
            'discount_value' => 1000, // 10 %
            'minimum_order_cents' => null,
            'usage_limit' => null,
            'usage_limit_per_user' => null,
            'times_used' => 0,
            'is_active' => true,
            'applies_to_all_products' => true,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'description' => 'A special seasonal discount on all pure botanical formulations.',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    /** A promotion without a code, applied to qualifying carts automatically. */
    public function automatic(): static
    {
        return $this->state(fn () => [
            'code' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addMonth(),
        ]);
    }

    /** A percentage off, e.g. `percentage(15)` for 15 %. */
    public function percentage(float $percent = 15.00): static
    {
        return $this->state(fn () => [
            'discount_type' => DiscountType::Percentage,
            'discount_value' => (int) round($percent * 100),
        ]);
    }

    /** A fixed amount off, in major units (euros). */
    public function fixed(float $amount = 10.00): static
    {
        return $this->state(fn () => [
            'discount_type' => DiscountType::FixedAmount,
            'discount_value' => (int) round($amount * 100),
        ]);
    }

    /** Minimum bag subtotal in major units (euros). */
    public function minimumOrder(?float $amount): static
    {
        return $this->state(fn () => [
            'minimum_order_cents' => $amount === null ? null : (int) round($amount * 100),
        ]);
    }
}
