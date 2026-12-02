<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StorageImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductVariant */
class ProductVariantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    private ?Product $product = null;

    /** Give the variant its product, for the per-variant unit price, without a query per variant. */
    public function forProduct(Product $product): static
    {
        $this->product = $product;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'variant_type' => $this->variant_type,
            'color_hex' => $this->color_hex,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'discount_percentage' => $this->discountPercentage(),
            'track_inventory' => $this->track_inventory,
            'available_quantity' => $this->availableQuantity(),
            'is_in_stock' => $this->isInStock(),
            'is_default' => $this->is_default,
            'image' => $this->image ? (new StorageImageService)->getImage($this->image) : null,
            'formatted_unit_price' => $this->product?->formattedUnitPrice($this->resource),
        ];
    }
}
