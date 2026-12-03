<?php

declare(strict_types=1);

namespace App\Actions\Reviews;

use App\Enums\ReviewStatus;
use App\Events\ReviewSubmitted;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewEligibility;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Save a customer's review of a product they received. It waits for a moderator before it is
 * shown or counted in the product's rating.
 */
final class SubmitReview
{
    public function __construct(
        protected ReviewEligibility $eligibility,
    ) {}

    /**
     * @param  array{rating: int, title?: string|null, body: string}  $data
     *
     * @throws AuthorizationException When the customer has not received this product.
     * @throws ValidationException When they already reviewed it.
     */
    public function execute(User $user, Product $product, array $data): Review
    {
        if ($this->eligibility->existingReview($user, $product) !== null) {
            throw self::alreadyReviewed();
        }

        $purchase = $this->eligibility->purchaseFor($user, $product)
            ?? throw new AuthorizationException('Only customers who received this product can review it.');

        try {
            /** @var Review $review */
            $review = $product->reviews()->create([
                'user_id' => $user->id,
                'order_item_id' => $purchase->id,
                'rating' => $data['rating'],
                'title' => filled($data['title'] ?? null) ? $data['title'] : null,
                'body' => $data['body'],
                'status' => ReviewStatus::Pending,
            ]);
        } catch (UniqueConstraintViolationException) {
            // A double submit that raced past the check above.
            throw self::alreadyReviewed();
        }

        ReviewSubmitted::dispatch($review);

        return $review;
    }

    private static function alreadyReviewed(): ValidationException
    {
        return ValidationException::withMessages(['body' => 'You have already reviewed this product.']);
    }
}
