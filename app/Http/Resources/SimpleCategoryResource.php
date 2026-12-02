<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Category;
use App\Services\StorageImageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Category */
class SimpleCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            // Listings often select only id, slug and name; the rest is sent when it was loaded.
            'image' => $this->whenHas('image', fn (): ?string => (new StorageImageService)->getImage($this->image, false), null),
            'image_srcset' => $this->whenHas('image', fn (): ?string => (new StorageImageService)->getSrcset($this->image, 'category'), null),
            'name' => $this->name,
            'description' => $this->whenHas('description', fn (): ?string => $this->description, null),
            'products_count' => $this->whenCounted('products', default: null),
        ];
    }
}
