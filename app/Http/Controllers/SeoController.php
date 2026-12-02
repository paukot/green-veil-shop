<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CacheKey;
use App\Enums\CacheTag;
use App\Models\Category;
use App\Models\Product;
use App\Services\Cache\AppCache;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * Every public storefront URL a crawler should index: the home page, the catalogue, and
     * each active category and product. Rendered once and cached until the catalogue or the
     * categories change (both flush CacheKey::Sitemap).
     */
    public function sitemap(): Response
    {
        $xml = AppCache::remember(
            CacheKey::Sitemap,
            fn (): string => view('seo.sitemap', ['urls' => $this->sitemapUrls()])->render(),
            [CacheTag::Catalog, CacheTag::Categories],
        );

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Served by the app rather than as a static file, so the sitemap line carries the
     * deployment's own absolute URL.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            // Private, per-visitor or transactional pages: nothing to index there.
            'Disallow: /account',
            'Disallow: /admin',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /favourites',
            'Disallow: /login',
            'Disallow: /orders',
            'Disallow: /products/search',
            'Disallow: /register',
            '',
            'Sitemap: '.route('seo.sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * @return list<array{loc: string, lastmod: ?string}>
     */
    private function sitemapUrls(): array
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('products.index'), 'lastmod' => null],
        ];

        Category::query()
            ->active()
            ->ordered()
            ->toBase()
            ->get(['slug', 'updated_at'])
            ->each(function (object $category) use (&$urls): void {
                $urls[] = [
                    'loc' => route('categories.show', $category->slug),
                    'lastmod' => $this->lastModified($category->updated_at),
                ];
            });

        // toBase() + lazyById(): ten thousand slugs without hydrating ten thousand models.
        Product::query()
            ->active()
            ->toBase()
            ->select(['id', 'slug', 'updated_at'])
            ->lazyById(1000)
            ->each(function (object $product) use (&$urls): void {
                $urls[] = [
                    'loc' => route('products.show', $product->slug),
                    'lastmod' => $this->lastModified($product->updated_at),
                ];
            });

        return $urls;
    }

    private function lastModified(?string $timestamp): ?string
    {
        return $timestamp === null ? null : substr(str_replace(' ', 'T', $timestamp), 0, 10);
    }
}
