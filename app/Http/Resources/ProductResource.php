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
use Illuminate\Support\Arr;

/**
 * The product page: everything the card shows (SimpleProductResource), plus the editorial,
 * regulatory and lookup detail and the variants to choose from.
 *
 * @mixin Product
 */
class ProductResource extends SimpleProductResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageService = new StorageImageService;

        return [
            // The page lists every variant, so the card's quick-add shortcut is not needed.
            ...Arr::except(parent::toArray($request), ['quick_add_variant']),

            'description' => $this->description,
            'default_variant_id' => $this->purchasableVariant()?->id,
            'unit_price_base_amount' => $this->unit_price_base_amount,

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

            // Brand & Series: the page also shows the brand's logo.
            'brand' => $this->whenLoaded('brand', fn (Brand $brand): array => [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => $brand->slug,
                'logo_path' => $imageService->getImage($brand->logo_path),
            ]),
            'series' => $this->series,

            // Relationships
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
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
