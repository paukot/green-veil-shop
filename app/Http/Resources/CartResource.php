<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\DeliveryOption;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The whole bag for the cart page, checkout and the browser's sync call: lines, totals,
 * promotions and delivery options priced against this bag's subtotal.
 *
 * @phpstan-import-type CartOverview from CartService
 *
 * @property CartOverview $resource
 */
class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $overview = $this->resource;
        $subtotal = $overview['summary']['subtotal'];

        return [
            'items' => CartLineResource::rows($overview['items']),
            'summary' => $overview['summary'],
            'applied_promotion' => $overview['applied_promotion'],
            'available_promotions' => $overview['available_promotions'],
            'delivery_options' => array_map(
                fn (DeliveryOption $option): array => DeliveryOptionResource::make($option)->withSubtotal($subtotal)->resolve($request),
                $overview['delivery_options'],
            ),
            'warnings' => $overview['warnings'],
        ];
    }
}
