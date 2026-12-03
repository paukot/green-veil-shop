<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Images\Contracts\ImageVariantOwner;
use App\Traits\HasImageVariants;
use Carbon\CarbonImmutable;
use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property string $path
 * @property string|null $alt_text
 * @property int $sort_order
 * @property bool $is_primary
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['product_id', 'path', 'alt_text', 'sort_order', 'is_primary'])]
class ProductImage extends Model implements ImageVariantOwner
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory, HasImageVariants;

    /** @var array<string, string> */
    protected array $imageVariants = ['path' => 'product'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
