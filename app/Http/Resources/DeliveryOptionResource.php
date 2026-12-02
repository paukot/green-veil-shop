<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\DeliveryOption;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DeliveryOption */
class DeliveryOptionResource extends JsonResource
{
    private ?Money $subtotal = null;

    /** Price the option for a bag, so it can say whether shipping is free. */
    public function withSubtotal(Money $subtotal): static
    {
        $this->subtotal = $subtotal;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'price' => $this->price,
            'free_threshold' => $this->free_threshold,
            'is_free' => $this->subtotal !== null && $this->isFreeFor($this->subtotal),
            'cost' => $this->subtotal !== null ? $this->costFor($this->subtotal) : $this->price,
            'delivery_label' => $this->estimatedDeliveryLabel(),
            'description' => $this->description,
        ];
    }
}
