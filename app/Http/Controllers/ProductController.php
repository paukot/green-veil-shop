<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CacheKey;
use App\Enums\CacheTag;
use App\Http\Requests\CatalogFilterRequest;
use App\Http\Requests\SearchProductsRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ReviewResource;
use App\Http\Resources\SimpleCategoryResource;
use App\Http\Resources\SimpleProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Services\BreadcrumbService;
use App\Services\Cache\AppCache;
use App\Services\ProductCatalogService;
use App\Services\ReviewEligibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    const int DEFAULT_PAGINATION = 12;

    const int DEFAULT_FEATURED_PAGINATION = 4;

    const int REVIEWS_PER_PAGE = 5;

    public function __construct(
        protected ProductCatalogService $catalogService,
        protected BreadcrumbService $breadcrumbService,
        protected ReviewEligibility $reviewEligibility,
    ) {}

    public function index(CatalogFilterRequest $request): Response
    {
        $products = $this->catalogService
            ->getFilteredProductsQuery($request->toQueryFilters())
            ->paginate(self::DEFAULT_PAGINATION)
            ->withQueryString();

        // Everything except the product page itself is lazy, so pagination (a partial reload
        // of `products`) skips the facet and category queries entirely.
        $facets = null;
        $resolveFacets = function () use (&$facets): array {
            return $facets ??= $this->catalogService->getFilterFacets();
        };

        return Inertia::render('Catalog/Index', [
            'products' => SimpleProductResource::collection($products)->additional(['total' => $products->total()]),
            'categories' => fn (): array => AppCache::remember(
                CacheKey::CatalogCategoriesList,
                fn (): array => SimpleCategoryResource::collection(
                    Category::query()
                        ->where('is_active', true)
                        ->withCount(['products' => fn (Builder $query) => $query->where('is_active', true)])
                        ->orderBy('sort_order')
                        ->get(['id', 'slug', 'name'])
                )->resolve(),
                [CacheTag::Categories, CacheTag::Catalog],
            ),
            'facets' => $resolveFacets,
            'priceRange' => fn (): array => $resolveFacets()['price_bounds'],
            'filters' => $request->toInertiaFilters(includeCategory: true),
        ]);
    }

    public function show(Request $request, Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'category:id,slug,name',
            'brand:id,slug,name,logo_path',
            'images' => fn (HasMany $query) => $query->orderBy('sort_order'),
            'promotions' => fn (BelongsToMany $query) => $query->where('is_active', true),
            'activeVariants',
            'skinTypes:id,name,slug',
            'hairTypes:id,name,slug',
            'effects:id,name,slug',
            'ingredients:id,name,slug',
            'claims:id,name,slug',
        ]);

        return Inertia::render('Catalog/Product', [
            'product' => ProductResource::make($product)->resolve(),
            'relatedProducts' => Inertia::optional(fn (): array => SimpleProductResource::collection(
                Product::query()
                    ->where('is_active', true)
                    ->where('id', '!=', $product->id)
                    ->when($product->category_id, fn (Builder $query) => $query->where('category_id', $product->category_id))
                    ->with(['category:id,slug,name', 'brand:id,slug,name', 'activeVariants'])
                    ->inRandomOrder()
                    ->limit(self::DEFAULT_FEATURED_PAGINATION)
                    ->get()
            )->resolve()),
            'breadcrumbs' => $this->breadcrumbService->getProductBreadcrumbs($product),
            // Newest first, five at a time; "Show more" appends the next page.
            'reviews' => Inertia::scroll(fn () => ReviewResource::collection(
                $product->reviews()
                    ->approved()
                    ->with(['user:id,name', 'orderItem:id,variant_name'])
                    ->latest()
                    ->latest('id')
                    ->paginate(self::REVIEWS_PER_PAGE, pageName: 'reviews_page')
            )),
            'reviewSummary' => fn (): array => $this->reviewSummary($product),
            'reviewState' => fn (): array => $this->reviewEligibility->stateFor($request->user('web'), $product),
        ]);
    }

    public function search(SearchProductsRequest $request): JsonResponse
    {
        $term = $request->term();

        if (mb_strlen($term) < 2) {
            return response()->json([
                'products' => [],
                'categories' => [],
                'total_matches' => 0,
            ]);
        }

        $productsQuery = $this->catalogService
            ->getFilteredProductsQuery(['q' => $term]);

        $totalMatches = (clone $productsQuery)->count();

        $products = $productsQuery
            ->limit(5)
            ->get();

        $categories = $this->catalogService->searchCategories($term);

        return response()->json([
            'products' => SimpleProductResource::collection($products)->resolve(),
            'categories' => SimpleCategoryResource::collection($categories)->resolve(),
            'total_matches' => $totalMatches,
        ]);
    }

    /**
     * The rating headline and how many approved reviews gave each star count.
     *
     * @return array{average: float|null, count: int, histogram: array<int, int>}
     */
    private function reviewSummary(Product $product): array
    {
        $counts = $product->reviews()
            ->approved()
            ->toBase()
            ->selectRaw('rating, COUNT(*) as aggregate')
            ->groupBy('rating')
            ->pluck('aggregate', 'rating');

        $histogram = [];
        foreach (range(5, 1) as $stars) {
            $histogram[$stars] = (int) ($counts[$stars] ?? 0);
        }

        return [
            'average' => $product->rating_avg,
            'count' => $product->rating_count,
            'histogram' => $histogram,
        ];
    }
}
