<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->paid(),
            'payment_id' => null,
            'amount_cents' => 1000,
            'currency' => 'EUR',
            'reason' => 'requested_by_customer',
            'provider_refund_id' => 're_test_'.$this->faker->unique()->bothify('????????????'),
            'admin_user_id' => null,
            'restocked' => false,
        ];
    }

    /** The amount in major units (euros). */
    public function amount(float $amount): static
    {
        return $this->state(fn () => ['amount_cents' => (int) round($amount * 100)]);
    }
}
