<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\Cart\CartLine;
use App\Services\StorageImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One bag line, flat, as the storefront keeps it in local storage.
 *
 * @property CartLine $resource
 */
class CartLineResource extends JsonResource
{
    /**
     * The bag's lines as plain rows, for an Inertia prop or a JSON body.
     *
     * @param  iterable<CartLine>  $lines
     * @return list<array<string, mixed>>
     */
    public static function rows(iterable $lines): array
    {
        return array_values(static::collection($lines)->resolve());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $line = $this->resource;
        $variant = $line->variant;
        $product = $line->product();
        $imageService = new StorageImageService;

        return [
            'variant_id' => $variant->id,
            'product_id' => $product->id,
            'quantity' => $line->quantity,
            'name' => $product->name,
            'variant_name' => $variant->name,
            'slug' => $product->slug,
            'sku' => $variant->sku,
            'image' => $imageService->getImage($variant->image ?? $product->main_image),
            'price' => $variant->price,
            'compare_at_price' => $variant->compare_at_price,
            'discount_percentage' => $variant->discountPercentage(),
            'line_total' => $line->lineTotal(),
            'track_inventory' => $variant->track_inventory,
            'available_quantity' => $variant->availableQuantity(),
            'is_in_stock' => $variant->isInStock(),
            'formatted_unit_price' => $product->formattedUnitPrice($variant),
            'brand' => $product->brand ? ['id' => $product->brand->id, 'name' => $product->brand->name, 'slug' => $product->brand->slug] : null,
            'category' => $product->category ? ['id' => $product->category->id, 'name' => $product->category->name, 'slug' => $product->category->slug] : null,
        ];
    }
}
