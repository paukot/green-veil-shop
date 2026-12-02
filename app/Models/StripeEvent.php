<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $order_id
 * @property string $stripe_event_id
 * @property string $type
 * @property CarbonImmutable|null $processed_at
 * @property array<string, mixed> $payload
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Order|null $order
 */
#[Fillable([
    'order_id', 'stripe_event_id', 'type', 'processed_at', 'payload',
])]
class StripeEvent extends Model
{
    protected function casts(): array
    {
        return [
            'processed_at' => 'immutable_datetime',
            'payload' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
