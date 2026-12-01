<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'number' => $this->number,
            'status' => $this->status->value,
            'payment_status' => $this->payment_status->value,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping' => $this->shipping,
            'tax' => $this->tax,
            'tax_rate_bps' => $this->tax_rate_bps,
            'invoice_number' => $this->invoice_number,
            'total' => $this->total,
            'refunded' => $this->refunded,
            'currency' => $this->currency,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'billing_address' => $this->billing_address,
            'notes' => $this->notes,
            'placed_at' => $this->placed_at?->format('F j, Y, g:i a') ?? 'Recently',
            'paid_at' => $this->paid_at?->format('F j, Y, g:i a'),

            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'deliveryOption' => SimpleDeliveryOptionResource::make($this->whenLoaded('deliveryOption')),
            'paymentOption' => PaymentOptionResource::make($this->whenLoaded('paymentOption')),
        ];
    }
}
