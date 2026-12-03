<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\SimpleProductResource;
use App\Models\Category;
use App\Services\BreadcrumbService;
use App\Services\ProductCatalogService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    const int DEFAULT_PAGINATION = 12;

    public function __construct(
        protected ProductCatalogService $catalogService,
        protected BreadcrumbService $breadcrumbService
    ) {}

    public function show(CatalogFilterRequest $request, Category $category): Response
    {
        abort_unless($category->is_active, 404);

        $category->load([
            'parent:id,slug,name',
            'children' => fn (HasMany $query) => $query->where('is_active', true)
                ->orderBy('sort_order')
                ->select(['id', 'parent_id', 'slug', 'name', 'image']),
        ]);

        // Include products from current category and active children
        $categoryIds = $category->children->pluck('id')->prepend($category->id);

        $products = $this->catalogService
            ->getFilteredProductsQuery($request->toQueryFilters())
            ->whereIn('category_id', $categoryIds)
            ->paginate(self::DEFAULT_PAGINATION)
            ->withQueryString();

        return Inertia::render('Catalog/Category', [
            'category' => fn (): array => CategoryResource::make($category)->resolve(),
            'products' => SimpleProductResource::collection($products)->additional(['total' => $products->total()]),
            'breadcrumbs' => fn (): array => $this->breadcrumbService->getCategoryBreadcrumbs($category),
            // Loads after the grid has painted; filter, sort and page changes never recompute it.
            'facets' => Inertia::defer(fn (): array => $this->catalogService->getFilterFacets($categoryIds->all()), 'sidebar'),
            'filters' => $request->toInertiaFilters(includeCategory: false),
        ]);
    }
}
