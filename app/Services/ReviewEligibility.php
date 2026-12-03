<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may review what: only customers who received the product, once per product.
 *
 * "Received" means a line on one of their delivered orders, so a review is always a verified
 * purchase and cancelled or refunded orders never qualify.
 */
class ReviewEligibility
{
    /** The delivered order line that lets this customer review the product, if any. */
    public function purchaseFor(User $user, Product $product): ?OrderItem
    {
        /** @var OrderItem|null $item */
        $item = OrderItem::query()
            ->where('product_id', $product->id)
            ->whereHas('order', fn (Builder $orders) => $orders
                ->where('user_id', $user->id)
                ->where('status', OrderStatus::Delivered))
            ->latest('id')
            ->first();

        return $item;
    }

    public function existingReview(User $user, Product $product): ?Review
    {
        /** @var Review|null $review */
        $review = $user->reviews()->where('product_id', $product->id)->first();

        return $review;
    }

    /**
     * The review state of a product page for the visitor.
     *
     * @return array{state: 'guest'|'not_purchased'|'eligible'|'reviewed', review: array{rating: int, status: string, status_label: string}|null}
     */
    public function stateFor(?User $user, Product $product): array
    {
        if ($user === null) {
            return ['state' => 'guest', 'review' => null];
        }

        $review = $this->existingReview($user, $product);

        if ($review !== null) {
            return ['state' => 'reviewed', 'review' => [
                'rating' => $review->rating,
                'status' => $review->status->value,
                'status_label' => $review->status->getLabel(),
            ]];
        }

        return [
            'state' => $this->purchaseFor($user, $product) !== null ? 'eligible' : 'not_purchased',
            'review' => null,
        ];
    }

    /**
     * Per product on the order: whether it can be reviewed now, or how its review stands.
     * Empty until the order is delivered.
     *
     * @return array<int, string> product id => 'can_review' | a {@see ReviewStatus} value
     */
    public function statesForOrder(Order $order): array
    {
        if ($order->status !== OrderStatus::Delivered || $order->user_id === null) {
            return [];
        }

        $productIds = $order->items
            ->filter(fn (OrderItem $item): bool => $item->product !== null && $item->product->is_active)
            ->pluck('product_id')
            ->unique()
            ->values();

        $reviews = Review::query()
            ->where('user_id', $order->user_id)
            ->whereIn('product_id', $productIds)
            ->pluck('status', 'product_id');

        return $productIds
            ->mapWithKeys(fn (mixed $productId): array => [
                (int) $productId => $reviews->has($productId) ? $reviews->get($productId)->value : 'can_review',
            ])
            ->all();
    }
}
