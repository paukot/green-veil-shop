<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CacheKey;
use App\Enums\CacheTag;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Country;
use App\Models\Effect;
use App\Models\HairType;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SkinType;
use App\Services\Cache\AppCache;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class ProductCatalogService
{
    /** @var list<string> Product copy covered by the FULLTEXT index. */
    private const array SEARCH_COLUMNS = ['name', 'short_description', 'description'];

    /**
     * Facets filtered through a relation, matched by slug: relation => its URL names.
     *
     * @var array<string, list<string>>
     */
    private const array RELATION_FILTERS = [
        'category' => ['category'],
        'brand' => ['brand', 'brands'],
        'skinTypes' => ['skin_type', 'skin_types'],
        'hairTypes' => ['hair_type', 'hair_types'],
        'effects' => ['effect', 'effects'],
        'ingredients' => ['ingredient', 'ingredients'],
        'claims' => ['claim', 'claims'],
    ];

    /**
     * Facets stored on the product row: column => its URL names.
     *
     * @var array<string, list<string>>
     */
    private const array COLUMN_FILTERS = [
        'classification' => ['classification', 'classifications'],
        'formula_type' => ['formula_type', 'formula_types'],
        'gender' => ['gender', 'genders'],
        'spf' => ['spf'],
        'manufactured_in' => ['manufactured_in', 'origin', 'origins'],
    ];

    /**
     * Build an active products query filtered and sorted by parameters.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    public function getFilteredProductsQuery(array $filters = []): Builder
    {
        $query = Product::query()
            ->select([
                'id',
                'category_id',
                'brand_id',
                'slug',
                'name',
                'short_description',
                'min_price_cents',
                'rating_avg',
                'rating_count',
                'is_active',
                'is_featured',
                'sort_order',
                'main_image',
                'volume',
                'unit',
                'unit_price_base_amount',
                'created_at',
            ])
            ->where('is_active', true)
            ->with(['category:id,slug,name', 'brand:id,slug,name', 'activeVariants']);

        // Search term: every word must appear (as a word prefix) in the copy, or the term in a SKU.
        $searchQuery = null;
        if (! empty($filters['q'])) {
            $term = trim((string) $filters['q']);
            $searchQuery = $this->fullTextQuery($term);

            if ($searchQuery !== null) {
                $query->joinSub($this->searchMatches($searchQuery, $term), 'search', 'search.product_id', '=', 'products.id');
            } else {
                $query->where(function (Builder $matches) use ($term): void {
                    $this->whereContains($matches, self::SEARCH_COLUMNS, $term);
                    $matches->orWhereHas('variants', fn (Builder $variants) => $this->whereContains($variants, ['sku'], $term));
                });
            }
        }

        // Facets: each accepts a slug list (comma-separated or array) under any of its URL names.
        foreach (self::RELATION_FILTERS as $relation => $keys) {
            $slugs = $this->filterValues($filters, $keys);
            if ($slugs !== []) {
                $query->whereHas($relation, fn (Builder $related) => $related->whereIn('slug', $slugs));
            }
        }

        foreach (self::COLUMN_FILTERS as $column => $keys) {
            $values = $this->filterValues($filters, $keys);
            if ($values !== []) {
                $query->whereIn($column, $values);
            }
        }

        // Price range, in whole euros from the URL, against the cheapest variant
        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $query->where('min_price_cents', '>=', Money::fromDecimal($filters['min_price'])->cents);
        }

        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $query->where('min_price_cents', '<=', Money::fromDecimal($filters['max_price'])->cents);
        }

        // Stock availability: any active variant that can be bought
        if (! empty($filters['in_stock']) && in_array($filters['in_stock'], [true, '1', 'true', 1], true)) {
            $query->whereHas('activeVariants', function (Builder $variants) {
                $variants->where(fn (Builder $q) => $q->where('track_inventory', false)->orWhere('stock_quantity', '>', 0));
            });
        }

        // Rating: average of approved reviews, e.g. 4 for "4 stars & up"
        if (isset($filters['min_rating']) && is_numeric($filters['min_rating'])) {
            $query->where('rating_avg', '>=', (int) $filters['min_rating']);
        }

        // Sorting
        $sort = $filters['sort'] ?? 'featured';
        match ($sort) {
            'price_asc' => $query->orderBy('min_price_cents', 'asc'),
            'price_desc' => $query->orderBy('min_price_cents', 'desc'),
            'newest' => $query->latest('id'),
            // Unrated products go last; between equal averages, the better-established one wins.
            'top_rated' => $query->orderByRaw('rating_avg IS NULL')->orderByDesc('rating_avg')->orderByDesc('rating_count')->latest('id'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            // A search with no explicit sort puts the closest matches first.
            default => $searchQuery !== null
                ? $query->orderByDesc('search.relevance')->latest('id')
                : $query->orderByDesc('is_featured')->orderBy('sort_order')->latest('id'),
        };

        return $query;
    }

    /**
     * Compute available filter facets with product counts.
     * Optionally scoped to specific category IDs (e.g. for a category page).
     *
     * @param  array<int>|null  $categoryIds
     * @return array<string, mixed>
     */
    public function getFilterFacets(?array $categoryIds = null): array
    {
        $normalizedCategoryIds = $categoryIds !== null
            ? array_values(array_unique(array_filter(array_map('intval', $categoryIds))))
            : null;

        if ($normalizedCategoryIds !== null) {
            sort($normalizedCategoryIds);
        }

        $cacheKey = empty($normalizedCategoryIds)
            ? CacheKey::CatalogFacetsGlobal->value
            : CacheKey::CatalogFacetsCategoryPrefix->with(implode('-', $normalizedCategoryIds));

        return AppCache::remember($cacheKey, fn (): array => [
            'brands' => $this->taxonomyFacet(new Brand, 'name', $normalizedCategoryIds),
            'skin_types' => $this->taxonomyFacet(new SkinType, 'sort_order', $normalizedCategoryIds),
            'hair_types' => $this->taxonomyFacet(new HairType, 'sort_order', $normalizedCategoryIds),
            'effects' => $this->taxonomyFacet(new Effect, 'sort_order', $normalizedCategoryIds),
            'ingredients' => $this->taxonomyFacet(new Ingredient, 'sort_order', $normalizedCategoryIds),
            'claims' => $this->taxonomyFacet(new Claim, 'sort_order', $normalizedCategoryIds),
            'classifications' => $this->columnFacet('classification', $normalizedCategoryIds),
            'formula_types' => $this->columnFacet('formula_type', $normalizedCategoryIds),
            'genders' => $this->columnFacet('gender', $normalizedCategoryIds),
            'spf' => $this->columnFacet('spf', $normalizedCategoryIds),
            'origins' => array_map(
                fn (array $origin): array => [...$origin, 'name' => Country::getNameByCode($origin['value']) ?? $origin['value']],
                $this->columnFacet('manufactured_in', $normalizedCategoryIds),
            ),
            'price_bounds' => $this->priceBounds($normalizedCategoryIds),
        ], [CacheTag::Catalog, CacheTag::Taxonomies]);
    }

    /**
     * Active products, limited to the given categories when there are any.
     *
     * @param  list<int>|null  $categoryIds
     * @param  Builder<Product>|null  $query  A products query to constrain, e.g. inside whereHas().
     * @return Builder<Product>
     */
    private function activeProducts(?array $categoryIds, ?Builder $query = null): Builder
    {
        return ($query ?? Product::query())
            ->where('is_active', true)
            ->when($categoryIds, fn (Builder $products) => $products->whereIn('category_id', $categoryIds));
    }

    /**
     * Taxonomy terms used by at least one active product, with how many use each.
     *
     * One join and GROUP BY rather than whereHas() plus a correlated count per term: on
     * 10,000 products that is about half the time, which matters while the cache is cold.
     *
     * @param  list<int>|null  $categoryIds
     * @return array<int, array{id: int, name: string, slug: string, products_count: int}>
     */
    private function taxonomyFacet(Brand|SkinType|HairType|Effect|Ingredient|Claim $taxonomy, string $orderBy, ?array $categoryIds): array
    {
        $table = $taxonomy->getTable();
        $products = $taxonomy->products();

        // The taxonomy's own query, so its soft-delete scope still applies.
        $query = $taxonomy->newQuery()->toBase();

        if ($products instanceof BelongsToMany) {
            $query->join($products->getTable(), $products->getQualifiedForeignPivotKeyName(), '=', "{$table}.id")
                ->join('products', 'products.id', '=', $products->getQualifiedRelatedPivotKeyName());
        } else {
            $query->join('products', $products->getQualifiedForeignKeyName(), '=', "{$table}.id");
        }

        return $query
            ->where('products.is_active', true)
            ->whereNull('products.deleted_at')
            ->when($categoryIds, fn (QueryBuilder $matching) => $matching->whereIn('products.category_id', $categoryIds))
            ->select("{$table}.id", "{$table}.name", "{$table}.slug")
            ->selectRaw('count(*) as products_count')
            ->groupBy("{$table}.id", "{$table}.name", "{$table}.slug", "{$table}.{$orderBy}")
            ->orderBy("{$table}.{$orderBy}")
            ->get()
            ->map(fn (object $term): array => [
                'id' => (int) $term->id,
                'name' => (string) $term->name,
                'slug' => (string) $term->slug,
                'products_count' => (int) $term->products_count,
            ])
            ->values()
            ->all();
    }

    /**
     * The distinct values of a product column among active products, with counts.
     *
     * @param  'classification'|'formula_type'|'gender'|'spf'|'manufactured_in'  $column
     * @param  list<int>|null  $categoryIds
     * @return array<int, array{value: string, count: int}>
     */
    private function columnFacet(string $column, ?array $categoryIds): array
    {
        return $this->activeProducts($categoryIds)
            ->toBase()
            ->whereNotNull($column)
            ->select("{$column} as value")
            ->selectRaw('count(*) as count')
            ->groupBy($column)
            ->get()
            ->map(fn (object $row): array => [
                'value' => (string) $row->value,
                'count' => (int) $row->count,
            ])
            ->values()
            ->all();
    }

    /**
     * Cheapest and dearest "from" prices in whole euros, rounded outwards, for the price slider.
     *
     * @param  list<int>|null  $categoryIds
     * @return array{min: int, max: int}
     */
    private function priceBounds(?array $categoryIds): array
    {
        $bounds = $this->activeProducts($categoryIds)
            ->toBase()
            ->selectRaw('min(min_price_cents) as min_cents, max(min_price_cents) as max_cents')
            ->first();

        return [
            'min' => (int) floor((int) ($bounds->min_cents ?? 0) / 100),
            'max' => (int) ceil((int) ($bounds->max_cents ?? 0) / 100),
        ];
    }

    /**
     * The term as a MySQL boolean-mode query in which every word is required and may be the
     * start of a longer word ("hydra crea" finds "hydrating cream"). Null where FULLTEXT is
     * unavailable (SQLite) or the term has no indexable word, so the caller falls back to LIKE.
     */
    private function fullTextQuery(string $term): ?string
    {
        if (! in_array((new Product)->getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return null;
        }

        // Words only: boolean-mode operators in the input would change the meaning. InnoDB does
        // not index words shorter than three characters, so requiring one would match nothing.
        $words = array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($term)) ?: [],
            fn (string $word): bool => mb_strlen($word) >= 3,
        );

        return $words === [] ? null : implode(' ', array_map(fn (string $word): string => "+{$word}*", $words));
    }

    /**
     * Product IDs matching a search, with a relevance score: copy matches from the FULLTEXT
     * index, plus products with the term in a variant's SKU.
     *
     * Found on its own and joined, because MySQL only uses a FULLTEXT index when MATCH drives
     * the lookup. Next to other conditions (is_active, an OR) it scores every row instead,
     * which on 10,000 products turned a 5 ms search into 8 seconds.
     */
    private function searchMatches(string $searchQuery, string $term): QueryBuilder
    {
        $columns = implode(', ', self::SEARCH_COLUMNS);

        $copyMatches = Product::query()
            ->toBase()
            ->select('id as product_id')
            ->selectRaw("match ({$columns}) against (? in boolean mode) as relevance", [$searchQuery])
            ->whereFullText(self::SEARCH_COLUMNS, $searchQuery, ['mode' => 'boolean']);

        $skuMatches = ProductVariant::query()
            ->toBase()
            ->select('product_id')
            ->selectRaw('0 as relevance')
            ->whereRaw("sku like ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%']);

        return DB::query()
            ->fromSub($copyMatches->unionAll($skuMatches), 'matches')
            ->select('product_id')
            ->selectRaw('max(relevance) as relevance')
            ->groupBy('product_id');
    }

    /**
     * The values of the first of a facet's URL names that is present.
     *
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function filterValues(array $filters, array $keys): array
    {
        foreach ($keys as $key) {
            if (isset($filters[$key])) {
                return $this->parseList($filters[$key]);
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    protected function parseList(mixed $value): array
    {
        if (empty($value)) {
            return [];
        }

        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map('trim', $items)));
    }

    /**
     * Active categories whose name contains the term, for the live search panel.
     *
     * @return Collection<int, Category>
     */
    public function searchCategories(string $term, int $limit = 3): Collection
    {
        $query = Category::query()->where('is_active', true);
        $this->whereContains($query, ['name'], $term);

        return $query->orderBy('sort_order')->limit($limit)->get(['id', 'slug', 'name']);
    }

    /**
     * Match rows where any of the columns contains the term. `%` and `_` typed by the shopper
     * are matched literally. `!` is the escape character because, unlike a backslash, it
     * means the same thing to MySQL and SQLite.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<literal-string>  $columns  Column names written in code, never user input.
     */
    private function whereContains(Builder $query, array $columns, string $term): void
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function (Builder $nested) use ($columns, $pattern): void {
            foreach ($columns as $column) {
                $nested->orWhereRaw($column." like ? escape '!'", [$pattern]);
            }
        });
    }
}
