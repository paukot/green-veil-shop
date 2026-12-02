<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A published review as the storefront shows it: first name and initial only.
 *
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'title' => $this->title,
            'body' => $this->body,
            'author' => $this->authorDisplayName(),
            'verified_purchase' => $this->isVerifiedPurchase(),
            'variant_name' => $this->whenLoaded('orderItem', fn (): ?string => $this->orderItem?->variant_name),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
