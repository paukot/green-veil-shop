<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\OrderStatusTransition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One entry of an order's history as the customer sees it. Staff notes and who made the
 * change stay in the admin panel.
 *
 * @mixin OrderStatusTransition
 */
class OrderStatusTransitionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'headline' => $this->headline(),
            'status' => $this->to_status->value,
            'payment_status' => $this->to_payment_status->value,
            'occurred_at' => $this->created_at->toISOString(),
        ];
    }
}
