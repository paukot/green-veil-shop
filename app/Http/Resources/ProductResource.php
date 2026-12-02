<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Brand;
use App\Models\Country;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StorageImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageService = new StorageImageService;
        $cheapest = $this->cheapestVariant();

        return [
            'id' => $this->id,
            'slug' => $this->slug,

            'name' => $this->name,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'main_image' => $imageService->getImage($this->main_image),
            'main_image_srcset' => $imageService->getSrcset($this->main_image, 'product'),

            // "From" price; the page prices the selected variant from `variants`.
            'price' => $cheapest?->price,
            'compare_at_price' => $cheapest?->compare_at_price,
            'discount_percentage' => $cheapest?->discountPercentage(),
            'has_price_range' => $this->hasPriceRange(),
            'is_in_stock' => $this->isInStock(),
            'rating_avg' => $this->rating_avg,
            'rating_count' => $this->rating_count ?? 0,
            'default_variant_id' => $this->purchasableVariant()?->id,

            // Volume & EU Unit Pricing (Directive 98/6/EC)
            'volume' => $this->volume ? (float) $this->volume : null,
            'unit' => $this->unit,
            'unit_price_base_amount' => $this->unit_price_base_amount,
            'formatted_unit_price' => $this->formattedUnitPrice($cheapest),

            // Cosmetic Classification & Demographics
            'classification' => $this->classification,
            'gender' => $this->gender,
            'age_range' => $this->age_range,
            'formula_type' => $this->formula_type,
            'spf' => $this->spf,

            // Origin & Regulatory
            'manufactured_in' => $this->manufactured_in,
            'manufactured_in_name' => Country::getNameByCode($this->manufactured_in),
            'pao_months' => $this->pao_months,
            'responsible_person' => $this->responsible_person,

            // Editorial & Regulatory Content
            'inci_list' => $this->inci_list,
            'how_to_use' => $this->how_to_use,
            'warnings' => $this->warnings,
            'custom_characteristics' => $this->custom_characteristics,

            // Brand & Series
            'brand' => $this->whenLoaded('brand', fn (Brand $brand): array => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->slug,
                'logo_path' => $imageService->getImage($brand->logo_path),
            ]),
            'series' => $this->series,

            // Relationships
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'category' => SimpleCategoryResource::make($this->whenLoaded('category')),
            'promotions' => PromotionResource::collection($this->whenLoaded('promotions')),
            'variants' => $this->whenLoaded('activeVariants', fn () => $this->activeVariants
                ->map(fn (ProductVariant $variant): ProductVariantResource => ProductVariantResource::make($variant)->forProduct($this->resource))
                ->values()),

            // Cosmetic Attribute Lookups
            'skin_types' => $this->whenLoaded('skinTypes', fn () => $this->skinTypes->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
            ])->values()),
            'hair_types' => $this->whenLoaded('hairTypes', fn () => $this->hairTypes->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
            ])->values()),
            'effects' => $this->whenLoaded('effects', fn () => $this->effects->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
            ])->values()),
            'ingredients' => $this->whenLoaded('ingredients', fn () => $this->ingredients->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
            ])->values()),
            'claims' => $this->whenLoaded('claims', fn () => $this->claims->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
            ])->values()),
        ];
    }
}
