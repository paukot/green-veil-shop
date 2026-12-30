<?php

declare(strict_types=1);

use Database\Seeders\Support\ProductCatalogue;
use Database\Seeders\Support\SeedImageCatalog;

/**
 * Photos a group can show, including those it borrows from its parents.
 *
 * @return list<string>
 */
function reachablePhotos(string $group): array
{
    $parent = SeedImageCatalog::PARENTS[$group] ?? null;

    return array_values(array_unique([
        ...SeedImageCatalog::productPaths($group),
        ...($parent === null ? [] : reachablePhotos($parent)),
    ]));
}

test('every category has enough photos for a varied listing and gallery', function () {
    foreach (array_keys(ProductCatalogue::CATEGORIES) as $category) {
        $group = ProductCatalogue::photoGroup($category);

        expect(count(reachablePhotos($group)))
            ->toBeGreaterThanOrEqual(SeedImageCatalog::COMFORTABLE_GROUP_SIZE, "Category {$category} has too few photos in {$group}.");
    }
});

test('every photo records where it came from and its licence', function () {
    foreach (SeedImageCatalog::photos() as $photos) {
        foreach ($photos as $photo) {
            expect($photo['url'])->toStartWith('https://')
                ->and($photo['page'])->toStartWith('https://')
                ->and($photo['license'])->toBeIn(['CC0 1.0', 'Public Domain Mark 1.0', 'Unsplash']);
        }
    }
});

test('a photo listed in several groups is downloaded once', function () {
    $downloads = SeedImageCatalog::downloads();
    $urls = array_column($downloads, 'url');

    expect($urls)->toHaveCount(count(array_unique($urls)))
        ->and(array_column($downloads, 'path'))->toHaveCount(count(array_unique(array_column($downloads, 'path'))));
});

test('ingredient photos match whole words of a product name', function (string $name, array $groups) {
    expect(SeedImageCatalog::ingredientGroups($name))->toEqualCanonicalizing($groups);
})->with([
    'two scents' => ['Rose & Almond Body Lotion', ['ingredient-rose', 'ingredient-almond']],
    'two-word ingredient' => ['Quiet Hour Aloe Vera Gel', ['ingredient-aloe-vera']],
    'part of a longer word' => ['Rosewood Eyeshadow Palette', []],
]);
