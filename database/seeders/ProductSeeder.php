<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Effect;
use App\Models\HairType;
use App\Models\Ingredient;
use App\Models\SkinType;
use Database\Seeders\Support\ProductCatalogue;
use Database\Seeders\Support\ProductGenerator;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills an empty shop with generated products. What they are is defined in ProductCatalogue.
 */
class ProductSeeder extends Seeder
{
    private const int TOTAL_PRODUCTS = 10_000;

    /** Products per insert; related rows are inserted along with them, so memory use stays flat. */
    private const int BATCH_SIZE = 500;

    /** MySQL allows 65,535 bound values per statement; variants have the most columns per product. */
    private const int ROWS_PER_INSERT = 2_000;

    /** Generated product key => [pivot table, its foreign key, the lookup model]. */
    private const array LOOKUPS = [
        'skin_types' => ['product_skin_type', 'skin_type_id', SkinType::class],
        'hair_types' => ['product_hair_type', 'hair_type_id', HairType::class],
        'effects' => ['product_effect', 'effect_id', Effect::class],
        'ingredients' => ['product_ingredient', 'ingredient_id', Ingredient::class],
        'claims' => ['product_claim', 'claim_id', Claim::class],
    ];

    public function run(): void
    {
        if (DB::table('products')->exists()) {
            return;
        }

        $seedImages = SeedImages::make();
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $categoryIds = Category::query()->pluck('id', 'slug');
        $brandIds = Brand::query()->pluck('id', 'name');
        $lookupIds = array_map(fn (array $lookup): array => $lookup[2]::query()->pluck('id', 'slug')->all(), self::LOOKUPS);

        $rows = [];

        foreach ((new ProductGenerator(BrandSeeder::CURATED_BRANDS))->generate(self::TOTAL_PRODUCTS) as $id => $item) {
            $group = ProductCatalogue::photoGroup($item['category']);

            $rows['products'][] = [
                'id' => $id,
                'category_id' => $categoryIds[$item['category']],
                'brand_id' => $brandIds[$item['brand']],
                'main_image' => $seedImages->photo($group, crc32($item['category']) + $item['position']),
                // Bulk inserts skip the variant observer that normally keeps the "from" price.
                'min_price_cents' => collect($item['variants'])->min('price_cents'),
                ...$item['product'],
                ...$timestamps,
            ];

            foreach ($item['variants'] as $variant) {
                $rows['product_variants'][] = ['product_id' => $id, ...$variant, ...$timestamps];
            }

            foreach (self::LOOKUPS as $key => [$table, $foreignKey]) {
                foreach ($item[$key] as $slug) {
                    $rows[$table][] = ['product_id' => $id, $foreignKey => $lookupIds[$key][$slug]];
                }
            }

            if ($id % self::BATCH_SIZE === 0) {
                $this->insert($rows);
                $rows = [];
            }
        }

        $this->insert($rows);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $rowsByTable  products first, as the rest refer to them
     */
    private function insert(array $rowsByTable): void
    {
        DB::transaction(function () use ($rowsByTable): void {
            foreach ($rowsByTable as $table => $rows) {
                foreach (array_chunk($rows, self::ROWS_PER_INSERT) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
        });
    }
}
