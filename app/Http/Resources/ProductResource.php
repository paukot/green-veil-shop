<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Brand;
use App\Models\Claim;
use App\Models\Country;
use App\Models\Effect;
use App\Models\HairType;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SkinType;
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
            'skin_types' => $this->whenLoaded('skinTypes', fn (): array => self::terms($this->skinTypes)),
            'hair_types' => $this->whenLoaded('hairTypes', fn (): array => self::terms($this->hairTypes)),
            'effects' => $this->whenLoaded('effects', fn (): array => self::terms($this->effects)),
            'ingredients' => $this->whenLoaded('ingredients', fn (): array => self::terms($this->ingredients)),
            'claims' => $this->whenLoaded('claims', fn (): array => self::terms($this->claims)),
        ];
    }

    /**
     * The cosmetic lookups (skin types, effects, ingredients...) all share one shape.
     *
     * @param  iterable<SkinType|HairType|Effect|Ingredient|Claim>  $terms
     * @return list<array{id: int, name: string, slug: string}>
     */
    private static function terms(iterable $terms): array
    {
        $rows = [];

        foreach ($terms as $term) {
            $rows[] = ['id' => $term->id, 'name' => $term->name, 'slug' => $term->slug];
        }

        return $rows;
    }
}
