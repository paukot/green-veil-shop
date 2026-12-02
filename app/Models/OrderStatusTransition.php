<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One entry in an order's lifecycle history. Rows are only ever inserted.
 *
 * @property int $id
 * @property int $order_id
 * @property OrderStatus|null $from_status
 * @property OrderStatus $to_status
 * @property PaymentStatus|null $from_payment_status
 * @property PaymentStatus $to_payment_status
 * @property string|null $actor_type
 * @property int|null $actor_id
 * @property string|null $note
 * @property CarbonImmutable $created_at
 * @property-read Order $order
 * @property-read User|AdminUser|null $actor
 */
#[Fillable([
    'order_id', 'from_status', 'to_status', 'from_payment_status', 'to_payment_status',
    'actor_type', 'actor_id', 'note', 'created_at',
])]
class OrderStatusTransition extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'from_payment_status' => PaymentStatus::class,
            'to_payment_status' => PaymentStatus::class,
            'created_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return MorphTo<Model, $this> */
    public function actor(): MorphTo
    {
        return $this->morphTo();
    }

    /** Whether this row records the order being placed rather than a later change. */
    public function isPlacement(): bool
    {
        return $this->from_status === null && $this->from_payment_status === null;
    }

    public function statusChanged(): bool
    {
        return $this->from_status !== null && $this->from_status !== $this->to_status;
    }

    public function paymentStatusChanged(): bool
    {
        return $this->from_payment_status !== null && $this->from_payment_status !== $this->to_payment_status;
    }

    /**
     * A short customer-facing description of what happened.
     *
     * The fulfilment change wins when both statuses moved at once (paid and now processing).
     */
    public function headline(): string
    {
        if ($this->isPlacement()) {
            return 'Order placed';
        }

        if ($this->paymentStatusChanged() && $this->to_payment_status === PaymentStatus::Paid) {
            return 'Payment confirmed';
        }

        if ($this->statusChanged()) {
            return match ($this->to_status) {
                OrderStatus::Processing => 'Being prepared',
                OrderStatus::Shipped => 'Dispatched',
                OrderStatus::Delivered => 'Delivered',
                OrderStatus::Cancelled => 'Order cancelled',
                OrderStatus::Refunded => 'Refunded in full',
                OrderStatus::PendingPayment => 'Awaiting payment',
            };
        }

        return match ($this->to_payment_status) {
            PaymentStatus::PartiallyRefunded => 'Partially refunded',
            PaymentStatus::Refunded => 'Refunded in full',
            PaymentStatus::Failed => 'Payment failed',
            PaymentStatus::Expired => 'Payment expired',
            PaymentStatus::Paid => 'Payment confirmed',
            PaymentStatus::Unpaid => 'Awaiting payment',
        };
    }

    /** Who made the change, as shown in the admin history. */
    public function actorLabel(): string
    {
        $actor = $this->actor;

        return match (true) {
            $actor instanceof AdminUser => "{$actor->name} (staff)",
            $actor instanceof User => "{$actor->name} (customer)",
            default => 'System',
        };
    }
}
