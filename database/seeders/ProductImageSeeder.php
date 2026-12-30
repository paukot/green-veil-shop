<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Support\ProductCatalogue;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class ProductImageSeeder extends Seeder
{
    /**
     * Give every product without a gallery two to four photos beside its main image, plus one
     * of each ingredient in its name.
     */
    public function run(): void
    {
        $seedImages = SeedImages::make();
        $timestamps = ['created_at' => now(), 'updated_at' => now()];

        DB::table('products')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereNotExists(fn ($query) => $query->from('product_images')->whereColumn('product_images.product_id', 'products.id'))
            ->select(['products.id', 'products.name', 'products.main_image', 'categories.slug as category_slug'])
            ->chunkById(1_000, function (Collection $products) use ($seedImages, $timestamps): void {
                $rows = $products->flatMap(fn (stdClass $product): array => array_map(
                    fn (string $path, int $index): array => [
                        'product_id' => $product->id,
                        'path' => $path,
                        'alt_text' => "{$product->name}, photo ".($index + 2),
                        'sort_order' => $index + 1,
                        'is_primary' => false,
                        ...$timestamps,
                    ],
                    $photos = $seedImages->gallery(ProductCatalogue::photoGroup($product->category_slug), $product->name, $product->main_image, $product->id, 2 + $product->id % 3),
                    array_keys($photos),
                ));

                DB::table('product_images')->insert($rows->all());
            }, 'products.id', 'id');
    }
}
