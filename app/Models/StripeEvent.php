<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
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
    use MassPrunable;

    /** Days a handled event is kept: long past Stripe's retry window, and for order history. */
    public const int RETENTION_DAYS = 90;

    protected function casts(): array
    {
        return [
            'processed_at' => 'immutable_datetime',
            'payload' => 'array',
        ];
    }

    /**
     * Handled events old enough that Stripe will never deliver them again. Events never handled
     * stay, so a stuck one can still be looked into.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->whereNotNull('processed_at')
            ->where('processed_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
