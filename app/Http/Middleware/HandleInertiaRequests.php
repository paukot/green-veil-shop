<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\CacheKey;
use App\Enums\CacheTag;
use App\Models\Category;
use App\Models\User;
use App\Services\Cache\AppCache;
use App\Services\CartService;
use App\Services\FavouriteService;
use App\Services\StorageImageService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // Closures: Inertia resolves shared props only for Inertia responses, and skips them on
        // partial reloads, so JSON endpoints and `only: [...]` visits don't pay for these queries.
        $navigation = fn (): array => AppCache::remember(
            CacheKey::StorefrontNavigation,
            function (): array {
                $storageImageService = app(StorageImageService::class);

                try {
                    return Category::query()
                        ->where('is_active', true)
                        ->whereNull('parent_id')
                        ->orderBy('sort_order')
                        ->with([
                            'children' => fn (HasMany $query) => $query->where('is_active', true)->orderBy('sort_order'),
                        ])
                        ->get(['id', 'slug', 'name', 'image', 'parent_id'])
                        ->map(fn (Category $cat) => [
                            'id' => $cat->id,
                            'slug' => $cat->slug,
                            'name' => $cat->name,
                            'image' => $storageImageService->getImage($cat->image, false),
                            'image_srcset' => $storageImageService->getSrcset($cat->image, 'category'),
                            'children' => $cat->children->map(fn (Category $child) => [
                                'id' => $child->id,
                                'slug' => $child->slug,
                                'name' => $child->name,
                            ])->values()->all(),
                        ])
                        ->values()
                        ->all();
                } catch (\Throwable) {
                    return [];
                }
            }, [CacheTag::Categories, CacheTag::Catalog]);

        return [
            ...parent::share($request),
            'name' => config('app.name', 'Green Veil'),
            // Absolute base for canonical links, Open Graph URLs and structured data.
            'app_url' => rtrim((string) config('app.url'), '/'),
            // Lets the storefront format amounts it computes itself exactly like the server does.
            'shop' => [
                'currency' => config('shop.currency'),
                'locale' => str_replace('_', '-', (string) config('shop.locale')),
            ],
            // Null outside demo mode. Everything the banner and checkout hint say comes from config/demo.php.
            'demo' => config('demo.enabled') ? [
                'notice' => (string) config('demo.notice'),
                'test_card' => config('demo.test_card'),
                'resets' => 'Resets nightly at '.config('demo.reset_at').' '.config('app.timezone'),
            ] : null,
            'navigation' => $navigation,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user instanceof User ? $user->email_verified_at?->toISOString() : null,
                    'created_at' => $user->created_at?->toISOString(),
                ] : null,
            ],
            'cart' => fn (): array => app(CartService::class)->summary($request),
            'notifications' => fn (): ?array => $user instanceof User
                ? ['unread_count' => $user->unreadNotifications()->count()]
                : null,
            'favourites' => fn (): array => app(FavouriteService::class)->getFavouriteProductIds($request),
            'flash' => [
                'success' => $request->session()->get('success'),
                'info' => $request->session()->get('info'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
