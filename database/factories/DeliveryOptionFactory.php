<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DeliveryOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryOption>
 */
class DeliveryOptionFactory extends Factory
{
    protected $model = DeliveryOption::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => $this->faker->unique()->slug(1),
            'name' => 'Standard Botanical Delivery',
            'price_cents' => 499,
            'free_threshold_cents' => 5000,
            'estimated_days_min' => 2,
            'estimated_days_max' => 4,
            'is_active' => true,
            'sort_order' => 1,
            'description' => 'Dispatched in recyclable botanical packaging.',
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    public function free(): static
    {
        return $this->state(fn () => [
            'price_cents' => 0,
            'free_threshold_cents' => 0,
        ]);
    }

    /** Free-shipping threshold in major units (euros). */
    public function withThreshold(float $threshold): static
    {
        return $this->state(fn () => [
            'free_threshold_cents' => (int) round($threshold * 100),
        ]);
    }

    /** Price in major units (euros). */
    public function price(float $price): static
    {
        return $this->state(fn () => [
            'price_cents' => (int) round($price * 100),
        ]);
    }

    public function withoutThreshold(): static
    {
        return $this->state(fn () => [
            'free_threshold_cents' => null,
        ]);
    }

    public function standard(): static
    {
        return $this->state(fn () => [
            'code' => 'standard',
            'name' => 'Standard Botanical Delivery',
            'price_cents' => 499,
            'free_threshold_cents' => 5000,
            'sort_order' => 1,
        ]);
    }

    public function express(): static
    {
        return $this->state(fn () => [
            'code' => 'express',
            'name' => 'Express Botanical Courier',
            'price_cents' => 999,
            'free_threshold_cents' => null,
            'sort_order' => 2,
        ]);
    }
}
