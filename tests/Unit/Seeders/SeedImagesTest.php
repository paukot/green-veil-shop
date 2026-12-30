<?php

declare(strict_types=1);

use Database\Seeders\Support\SeedImageCatalog;
use Database\Seeders\Support\SeedImages;
use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Seed images on a disk where only the given files were downloaded, or all of them.
 *
 * @param  list<string>|null  $files
 */
function seedImagesWith(?array $files = null): SeedImages
{
    $disk = Mockery::mock(Filesystem::class);
    $disk->allows('exists')->andReturnUsing(fn (string $path): bool => $files === null || in_array($path, $files, true));

    return new SeedImages($disk);
}

test('a gallery never repeats a photo or the main image', function () {
    $seedImages = seedImagesWith();

    foreach (['lipstick', 'mist', 'cotton', 'bath'] as $group) {
        foreach (range(1, 60) as $productId) {
            $mainImage = $seedImages->photo($group, $productId);
            $photos = [$mainImage, ...$seedImages->gallery($group, 'Rose & Almond', $mainImage, $productId, 4)];

            expect($photos)->toHaveCount(7)->toHaveCount(count(array_unique($photos)));
        }
    }
});

test('a gallery ends with a photo of each ingredient in the product name', function () {
    $gallery = seedImagesWith()->gallery('body-lotion', 'Coconut & Vanilla Body Milk', null, 1, 2);

    expect($gallery)->toHaveCount(4)
        ->and(SeedImageCatalog::productPaths('ingredient-coconut'))->toContain($gallery[2])
        ->and(SeedImageCatalog::productPaths('ingredient-vanilla'))->toContain($gallery[3]);
});

test('a thin group shows its own photos first and borrows the rest from its parent', function () {
    $ownPhotos = SeedImageCatalog::productPaths('mist');
    $pool = seedImagesWith()->pool('mist');

    expect($pool)->toHaveCount(SeedImageCatalog::COMFORTABLE_GROUP_SIZE)
        ->and(array_slice($pool, 0, count($ownPhotos)))->toBe($ownPhotos)
        ->and(array_diff(array_slice($pool, count($ownPhotos)), SeedImageCatalog::productPaths('perfume')))->toBe([]);
});

test('only downloaded photos are used', function () {
    $downloaded = SeedImageCatalog::productPaths('perfume')[3];

    expect(seedImagesWith([$downloaded])->pool('perfume'))->toBe([$downloaded])
        ->and(seedImagesWith([])->photo('perfume', 0))->toBeNull()
        ->and(seedImagesWith([])->gallery('perfume', 'Rose', null, 1, 3))->toBe([]);
});
