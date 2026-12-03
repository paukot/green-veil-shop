<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Observers\ReviewObserver;
use Carbon\CarbonImmutable;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $user_id
 * @property int|null $order_item_id
 * @property int $rating
 * @property string|null $title
 * @property string $body
 * @property ReviewStatus $status
 * @property int|null $moderated_by
 * @property CarbonImmutable|null $moderated_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Product $product
 * @property-read User $user
 * @property-read OrderItem|null $orderItem
 * @property-read AdminUser|null $moderator
 */
#[Fillable(['product_id', 'user_id', 'order_item_id', 'rating', 'title', 'body', 'status', 'moderated_by', 'moderated_at'])]
#[ObservedBy([ReviewObserver::class])]
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    public const int MIN_RATING = 1;

    public const int MAX_RATING = 5;

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => ReviewStatus::class,
            'moderated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'moderated_by');
    }

    /**
     * Reviews shown on the storefront.
     *
     * @param  Builder<Review>  $query
     * @return Builder<Review>
     */
    #[Scope]
    protected function approved(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Approved);
    }

    /**
     * Reviews waiting for a moderator.
     *
     * @param  Builder<Review>  $query
     * @return Builder<Review>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Pending);
    }

    public function isVerifiedPurchase(): bool
    {
        return $this->order_item_id !== null;
    }

    /** "Sophie N." — reviews show the first name and an initial, never the full name. */
    public function authorDisplayName(): string
    {
        $parts = preg_split('/\s+/', trim($this->user->name)) ?: [];
        $first = $parts[0] ?? 'Customer';
        $last = count($parts) > 1 ? end($parts) : '';

        return $last !== '' ? $first.' '.mb_strtoupper(mb_substr($last, 0, 1)).'.' : $first;
    }
}
