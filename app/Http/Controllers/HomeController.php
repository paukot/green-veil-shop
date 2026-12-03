<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CacheKey;
use App\Http\Resources\PromotionResource;
use App\Http\Resources\SimpleCategoryResource;
use App\Http\Resources\SimpleProductResource;
use App\Http\Resources\SliderItemResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\SliderItem;
use App\Services\Cache\StorefrontCache;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $heroSlides = StorefrontCache::remember(
            CacheKey::HomeHeroSlides,
            fn () => SliderItemResource::collection(SliderItem::query()->visible()->get())->resolve(),
        );

        $promotions = StorefrontCache::remember(
            CacheKey::HomePromotions,
            fn () => PromotionResource::collection(
                Promotion::query()
                    ->active()
                    ->get()
                    ->filter(fn (Promotion $promo) => $promo->isCurrentlyActive())
            )->resolve(),
        );

        $featuredCategories = StorefrontCache::remember(
            CacheKey::HomeFeaturedCategories,
            fn () => SimpleCategoryResource::collection(
                Category::query()
                    ->active()
                    ->ordered()
                    ->whereNull('parent_id')
                    ->take(6)
                    ->get()
            )->resolve(),
        );

        return Inertia::render('Home', [
            'heroSlides' => $heroSlides,
            'promotions' => $promotions,
            'featuredCategories' => $featuredCategories,
            'featuredProducts' => Inertia::optional(fn () => StorefrontCache::remember(
                CacheKey::HomeFeaturedProducts,
                fn () => SimpleProductResource::collection(
                    Product::query()
                        ->active()
                        ->featured()
                        ->with(['category', 'brand:id,slug,name', 'activeVariants'])
                        ->orderBy('sort_order')
                        ->take(8)
                        ->get()
                )->resolve(),
            )),
        ]);
    }
}
