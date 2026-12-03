<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Product;

test('sitemap lists the storefront, active categories and active products only', function () {
    $category = Category::factory()->create(['slug' => 'serums', 'is_active' => true]);
    $hiddenCategory = Category::factory()->create(['slug' => 'archived', 'is_active' => false]);
    $product = Product::factory()->for($category)->create(['slug' => 'glow-serum', 'is_active' => true]);
    $hiddenProduct = Product::factory()->for($category)->create(['slug' => 'old-serum', 'is_active' => false]);

    $response = $this->get(route('seo.sitemap'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    // Every <url> element is named "url", so iterate without keys or they overwrite each other.
    $locations = collect(iterator_to_array(simplexml_load_string($response->getContent())->url, false))
        ->map(fn (SimpleXMLElement $url): string => (string) $url->loc);

    expect($locations)
        ->toContain(route('home'), route('products.index'))
        ->toContain(route('categories.show', $category), route('products.show', $product))
        ->not->toContain(route('categories.show', $hiddenCategory))
        ->not->toContain(route('products.show', $hiddenProduct));
});

test('a product added after the sitemap was cached appears in it', function () {
    $this->get(route('seo.sitemap'))->assertOk();

    $product = Product::factory()->create(['slug' => 'brand-new-balm', 'is_active' => true]);

    $this->get(route('seo.sitemap'))->assertSee(route('products.show', $product), false);
});

test('robots.txt keeps private pages out and points crawlers at the sitemap', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Disallow: /checkout')
        ->assertSee('Disallow: /account')
        ->assertSee('Sitemap: '.route('seo.sitemap'));
});
