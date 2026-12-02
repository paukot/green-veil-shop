<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentOption;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'number' => Order::generateNumber(),
            'user_id' => User::factory(),
            'delivery_option_id' => DeliveryOption::factory(),
            'payment_option_id' => PaymentOption::factory(),
            'promotion_id' => null,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Unpaid,
            'stripe_session_id' => null,
            'stripe_payment_intent_id' => null,
            'stripe_charge_id' => null,
            'subtotal_cents' => 5000,
            'shipping_cents' => 499,
            'discount_cents' => 0,
            'tax_cents' => 0,
            'tax_rate_bps' => 0,
            'total_cents' => 5499,
            'currency' => 'EUR',
            'customer_name' => $this->faker->name(),
            'customer_email' => $this->faker->safeEmail(),
            'customer_phone' => $this->faker->phoneNumber(),
            'shipping_address' => [
                'line1' => '12 Rosewood Lane',
                'line2' => null,
                'city' => 'Dublin',
                'postal_code' => 'D02 X285',
                'country' => 'IE',
            ],
            'shipping_country' => 'IE',
            'billing_address' => [
                'line1' => '12 Rosewood Lane',
                'line2' => null,
                'city' => 'Dublin',
                'postal_code' => 'D02 X285',
                'country' => 'IE',
            ],
            'notes' => null,
            'placed_at' => now(),
            'paid_at' => null,
        ];
    }

    /**
     * Start each order's history with a placement row in its current state, the way PlaceOrder
     * does, without dispatching events.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Order $order): void {
            $order->transitions()->create([
                'to_status' => $order->status,
                'to_payment_status' => $order->payment_status,
                'created_at' => $order->placed_at ?? now(),
            ]);
        });
    }

    public function guest(): static
    {
        return $this->state(fn () => [
            'user_id' => null,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
        ]);
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
        ]);
    }

    public function pendingPayment(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Unpaid,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function unpaid(): static
    {
        return $this->state(fn () => [
            'payment_status' => PaymentStatus::Unpaid,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Cancelled,
        ]);
    }

    /** An order whose reserved stock and promotion usage were already given back. */
    public function reservationsReleased(): static
    {
        return $this->state(fn () => [
            'reservations_released_at' => now(),
        ]);
    }

    public function shipped(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Shipped,
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Delivered,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Failed,
        ]);
    }

    public function withoutPaymentOption(): static
    {
        return $this->state(fn () => [
            'payment_option_id' => null,
        ]);
    }

    /** Totals in major units (euros), for tests that care about the amount. */
    public function totals(float $subtotal, float $shipping = 0.0, float $discount = 0.0): static
    {
        return $this->state(fn () => [
            'subtotal_cents' => (int) round($subtotal * 100),
            'shipping_cents' => (int) round($shipping * 100),
            'discount_cents' => (int) round($discount * 100),
            'total_cents' => (int) round(($subtotal + $shipping - $discount) * 100),
        ]);
    }

    /** Add lines at a unit price in major units (euros) and recompute the totals from them. */
    public function withItems(int $count = 2, float $unitPrice = 25.00): static
    {
        return $this->afterCreating(function (Order $order) use ($count, $unitPrice) {
            $items = OrderItem::factory()->count($count)->quantity(1)->unitPrice($unitPrice)->create(['order_id' => $order->id]);

            $subtotalCents = (int) $items->sum('line_total_cents');

            $order->updateQuietly([
                'subtotal_cents' => $subtotalCents,
                // Prices include VAT, so tax_cents is part of the total, not added to it.
                'total_cents' => $subtotalCents + $order->shipping_cents - $order->discount_cents,
            ]);
        });
    }
}
