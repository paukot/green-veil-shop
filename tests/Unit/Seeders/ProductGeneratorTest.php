<?php

declare(strict_types=1);

use Database\Seeders\BrandSeeder;
use Database\Seeders\Support\ProductCatalogue;
use Database\Seeders\Support\ProductGenerator;

/** The full demo catalogue, generated once for the tests that only read it. */
function demoCatalogue(): array
{
    static $products = null;

    return $products ??= iterator_to_array((new ProductGenerator(BrandSeeder::CURATED_BRANDS))->generate(10_000));
}

it('gives every product its own name and slug', function () {
    $products = array_column(demoCatalogue(), 'product');

    expect(array_unique(array_column($products, 'name')))->toHaveCount(10_000)
        ->and(array_unique(array_column($products, 'slug')))->toHaveCount(10_000);
});

it('gives every variant its own SKU and barcode', function () {
    $variants = array_merge(...array_column(demoCatalogue(), 'variants'));

    expect(array_unique(array_column($variants, 'sku')))->toHaveCount(count($variants))
        ->and(array_unique(array_column($variants, 'barcode')))->toHaveCount(count($variants));
});

it('only sells product types that belong to the category', function () {
    foreach (demoCatalogue() as $item) {
        $type = json_decode($item['product']['custom_characteristics'], true)['Type'];

        expect(ProductCatalogue::category($item['category'])['types'])->toContain($type)
            ->and($item['product']['name'])->toEndWith($type);
    }
});

it('never lists one product type in two categories', function () {
    $types = array_merge(...array_values(array_column(ProductCatalogue::CATEGORIES, 'types')));

    expect(array_diff_assoc($types, array_unique($types)))->toBe([]);
});

it('keeps brands to the sections they sell in', function () {
    $brands = array_column(BrandSeeder::CURATED_BRANDS, 'series', 'name');

    foreach (demoCatalogue() as $item) {
        $section = ProductCatalogue::category($item['category'])['section'];
        $sections = explode(' ', implode(' ', array_keys($brands[$item['brand']])));

        expect($sections)->toContain($section);
    }
});

it('offers three to ten shades without pictures in colour categories', function () {
    foreach (demoCatalogue() as $item) {
        if (ProductCatalogue::category($item['category'])['palette'] === null) {
            continue;
        }

        expect(count($item['variants']))->toBeBetween(3, 10)
            ->and(array_filter(array_column($item['variants'], 'image')))->toBe([])
            ->and(array_filter(array_column($item['variants'], 'color_hex')))->toHaveCount(count($item['variants']));
    }
});

it('gives every product exactly one default variant', function () {
    foreach (demoCatalogue() as $item) {
        expect(array_filter(array_column($item['variants'], 'is_default')))->toHaveCount(1);
    }
});

it('fills in every placeholder in the product text', function () {
    foreach (demoCatalogue() as $item) {
        expect(implode(' ', array_filter($item['product'], is_string(...))))->not->toMatch('/\{(a|trait|type|active)\}/');
    }
});

it('generates the same catalogue every time', function () {
    $again = iterator_to_array((new ProductGenerator(BrandSeeder::CURATED_BRANDS))->generate(500));

    expect($again)->toBe(array_slice(demoCatalogue(), 0, 500, preserve_keys: true));
});

it('refuses to repeat itself when a category runs out of combinations', function () {
    $generator = new ProductGenerator([['name' => 'Solo', 'country' => 'PL', 'class' => 'drugstore', 'series' => [implode(' ', array_keys(ProductCatalogue::SECTIONS)) => ['One']]]]);

    iterator_to_array($generator->generate(10_000));
})->throws(LengthException::class);
