<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Brand;
use App\Models\Product;
use App\Services\StorageImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class SimpleProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageService = new StorageImageService;
        $cheapest = $this->cheapestVariant();
        $variantCount = $this->activeVariants->count();
        $onlyVariant = $variantCount === 1 ? $this->activeVariants->first() : null;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'short_description' => $this->short_description,
            'price' => $cheapest?->price,
            'compare_at_price' => $cheapest?->compare_at_price,
            'discount_percentage' => $cheapest?->discountPercentage(),
            'has_price_range' => $this->hasPriceRange(),
            'main_image' => $imageService->getImage($this->main_image),
            'main_image_srcset' => $imageService->getSrcset($this->main_image, 'product'),
            'category' => SimpleCategoryResource::make($this->whenLoaded('category')),
            'is_in_stock' => $this->isInStock(),
            'rating_avg' => $this->rating_avg,
            'rating_count' => $this->rating_count ?? 0,
            'brand' => $this->whenLoaded('brand', fn (Brand $brand): array => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->slug,
            ]),
            'volume' => $this->volume ? (float) $this->volume : null,
            'unit' => $this->unit,
            'formatted_unit_price' => $this->formattedUnitPrice($cheapest),
            'variants_count' => $variantCount,
            // Single-variant products can go straight into the bag from a card; the rest need a choice.
            'quick_add_variant' => $onlyVariant ? ProductVariantResource::make($onlyVariant)->forProduct($this->resource) : null,
        ];
    }
}
