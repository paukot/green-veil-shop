<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\PaymentStatus;
use App\Support\Money;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property string $driver
 * @property string|null $stripe_session_id
 * @property string|null $stripe_payment_intent_id
 * @property string|null $stripe_charge_id
 * @property PaymentStatus $status
 * @property int $amount_cents
 * @property-read Money $amount
 * @property string $currency
 * @property string|null $failure_reason
 * @property Carbon|null $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'order_id', 'driver', 'stripe_session_id', 'stripe_payment_intent_id', 'stripe_charge_id',
    'status', 'amount_cents', 'currency', 'failure_reason', 'paid_at',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_cents' => 'integer',
            'amount' => MoneyCast::class.':amount_cents',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Create or update the row for one payment attempt.
     *
     * A Stripe attempt is one Checkout Session, so a retried checkout gets a row of its own
     * instead of overwriting the first. Without a session id (offline payments, or an event that
     * names none) the latest attempt for the gateway is updated. The amount and currency always
     * come from the order.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function recordAttempt(Order $order, string $driver, array $attributes = [], ?string $sessionId = null): self
    {
        $sessionId ??= $driver === 'stripe' ? $order->stripe_session_id : null;
        $values = [...$attributes, 'amount_cents' => $order->total_cents, 'currency' => $order->currency];

        if ($sessionId !== null) {
            return static::query()->updateOrCreate(
                ['order_id' => $order->id, 'driver' => $driver, 'stripe_session_id' => $sessionId],
                $values,
            );
        }

        $latest = static::query()->where('order_id', $order->id)->where('driver', $driver)->latest('id')->first();

        if ($latest) {
            $latest->update($values);

            return $latest;
        }

        return static::query()->create(['order_id' => $order->id, 'driver' => $driver, ...$values]);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
