<?php

declare(strict_types=1);

use App\Actions\Reviews\ModerateReview;
use App\Enums\CacheKey;
use App\Enums\ReviewStatus;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Country;
use App\Models\DeliveryOption;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\SkinType;
use App\Models\SliderItem;
use App\Services\Cache\StorefrontCache;
use Illuminate\Support\Facades\Cache;

/** Whether the entry warmed with 'warm' is still served, rather than rebuilt. */
function storefrontEntryIsWarm(CacheKey $key): bool
{
    return StorefrontCache::remember($key, fn (): string => 'rebuilt') === 'warm';
}

describe('StorefrontCache', function () {
    beforeEach(function () {
        StorefrontCache::enable();
        StorefrontCache::flush();
    });

    afterEach(function () {
        StorefrontCache::resetState();
    });

    it('runs the callback every time while caching is disabled', function () {
        StorefrontCache::disable();

        $calls = 0;
        $build = function () use (&$calls): string {
            $calls++;

            return "build_{$calls}";
        };

        expect(StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, $build))->toBe('build_1')
            ->and(StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, $build))->toBe('build_2');
    });

    it('serves the cached value until the cache is flushed', function () {
        $calls = 0;
        $build = function () use (&$calls): string {
            $calls++;

            return "build_{$calls}";
        };

        expect(StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, $build))->toBe('build_1')
            ->and(StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, $build))->toBe('build_1');

        StorefrontCache::flush();

        expect(StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, $build))->toBe('build_2');
    });

    it('expires entries after the default 5 minutes', function () {
        StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, fn (): string => 'warm');

        $this->travel(4)->minutes();
        expect(storefrontEntryIsWarm(CacheKey::CatalogFacetsGlobal))->toBeTrue();

        $this->travel(2)->minutes();
        expect(storefrontEntryIsWarm(CacheKey::CatalogFacetsGlobal))->toBeFalse();
    });

    it('runs a failing callback once, lets its exception through and caches nothing', function () {
        $calls = 0;

        expect(function () use (&$calls) {
            StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, function () use (&$calls) {
                $calls++;

                throw new RuntimeException('database is down');
            });
        })->toThrow(RuntimeException::class, 'database is down');

        expect($calls)->toBe(1)
            ->and(StorefrontCache::remember(CacheKey::CatalogFacetsGlobal, fn (): string => 'built'))->toBe('built');
    });

    it('rebuilds storefront data after an admin edit', function (Closure $makeModel, string $change) {
        $model = $makeModel();
        if ($change === 'restored') {
            $model->delete();
        }

        StorefrontCache::remember(CacheKey::HomeFeaturedProducts, fn (): string => 'warm');
        expect(storefrontEntryIsWarm(CacheKey::HomeFeaturedProducts))->toBeTrue();

        match ($change) {
            'saved' => $model->touch(),
            'deleted' => $model->delete(),
            'restored' => $model->restore(),
        };

        expect(storefrontEntryIsWarm(CacheKey::HomeFeaturedProducts))->toBeFalse();
    })->with([
        'product edited' => [fn () => Product::factory()->create(), 'saved'],
        'product restored' => [fn () => Product::factory()->create(), 'restored'],
        'variant edited' => [fn () => ProductVariant::factory()->create(), 'saved'],
        'category edited' => [fn () => Category::factory()->create(), 'saved'],
        'brand edited' => [fn () => Brand::factory()->create(), 'saved'],
        'skin type added' => [fn () => SkinType::query()->create(['name' => 'Oily', 'slug' => 'oily']), 'saved'],
        'promotion removed' => [fn () => Promotion::factory()->create(), 'deleted'],
        'slide restored' => [fn () => SliderItem::factory()->create(), 'restored'],
        'delivery option edited' => [fn () => DeliveryOption::factory()->create(), 'saved'],
        'payment option edited' => [fn () => PaymentOption::factory()->create(), 'saved'],
        'country edited' => [fn () => Country::factory()->create(['code' => 'TE', 'name' => 'Testland']), 'saved'],
        'country removed' => [fn () => Country::factory()->create(['code' => 'TE', 'name' => 'Testland']), 'deleted'],
    ]);

    it('rebuilds the featured product cards when a review is published', function () {
        $review = Review::factory()->create();
        StorefrontCache::remember(CacheKey::HomeFeaturedProducts, fn (): string => 'warm');

        app(ModerateReview::class)->execute($review, ReviewStatus::Approved);

        expect(storefrontEntryIsWarm(CacheKey::HomeFeaturedProducts))->toBeFalse();
    });

    it('serves fresh options after an edit', function () {
        $delivery = DeliveryOption::factory()->create(['price_cents' => 500]);
        DeliveryOption::getActiveOptions();

        $delivery->update(['price_cents' => 1250]);

        expect(DeliveryOption::getActiveOptions()->firstWhere('id', $delivery->id)?->price->cents)->toBe(1250);
    });

    it('shows the same homepage prices from the cache as from the database', function () {
        // The array store skips serialization by default, which hid this from the tests.
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');

        Promotion::factory()->create(['is_active' => true, 'minimum_order_cents' => 2500]);
        // One variant, so the card also carries the nested quick-add variant.
        Product::factory()->featured()->price(19.99)->create();

        $homeProps = fn (): array => $this->get(route('home'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'Home',
            'X-Inertia-Partial-Data' => 'promotions,featuredProducts',
        ])->assertOk()->json('props');

        $fresh = $homeProps();
        $cached = $homeProps();

        expect($fresh['promotions'][0]['minimum_order']['formatted'])->toBe('€25.00')
            ->and($fresh['featuredProducts'][0]['price']['formatted'])->toBe('€19.99')
            ->and($fresh['featuredProducts'][0]['quick_add_variant'])->not->toBeNull()
            ->and($cached['promotions'])->toBe($fresh['promotions'])
            ->and($cached['featuredProducts'])->toBe($fresh['featuredProducts']);
    });

    it('flushes everything with artisan app:cache-flush', function () {
        StorefrontCache::remember(CacheKey::CountriesOptions, fn (): string => 'warm');
        StorefrontCache::remember(CacheKey::DeliveryOptionsActive, fn (): string => 'warm');

        $this->artisan('app:cache-flush')->assertSuccessful();

        expect(storefrontEntryIsWarm(CacheKey::CountriesOptions))->toBeFalse()
            ->and(storefrontEntryIsWarm(CacheKey::DeliveryOptionsActive))->toBeFalse();
    });
});
