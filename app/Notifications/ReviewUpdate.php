<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a customer whether their review was published. Opening it leads to the product page.
 */
class ReviewUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $kind,
        public string $productSlug,
        public string $title,
        public string $body,
    ) {
        $this->afterCommit();
    }

    public static function for(Review $review): self
    {
        $productName = $review->product->name;

        return $review->status === ReviewStatus::Approved
            ? new self('review_published', $review->product->slug, 'Your review is live', "Thanks for reviewing {$productName}. It now shows on the product page.")
            : new self('review_rejected', $review->product->slug, 'Review not published', "Your review of {$productName} did not meet our review guidelines, so it was not published.");
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, product_slug: string, title: string, body: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'product_slug' => $this->productSlug,
            'title' => $this->title,
            'body' => $this->body,
        ];
    }
}
