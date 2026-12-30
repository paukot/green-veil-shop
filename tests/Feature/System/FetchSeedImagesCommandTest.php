<?php

declare(strict_types=1);

use Database\Seeders\Support\SeedImageCatalog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

/** A real photo of the given size, as image servers send it. */
function fakePhoto(int $width, int $height): string
{
    return UploadedFile::fake()->image('photo.jpg', $width, $height)->getContent();
}

/** Mark every photo as downloaded except the given number of them. */
function leaveMissing(int $count): void
{
    foreach (array_slice(SeedImageCatalog::downloads(), $count) as $download) {
        Storage::disk('public')->put($download['path'], 'already-here');
    }
}

beforeEach(function () {
    Http::preventStrayRequests();
    Storage::fake('public');
    Sleep::fake();
});

it('downloads every catalogue image to the public disk', function () {
    Http::fake(['*' => Http::response(fakePhoto(12, 8))]);

    $this->artisan('app:fetch-seed-images')->assertSuccessful();

    foreach (SeedImageCatalog::downloads() as $download) {
        Storage::disk('public')->assertExists($download['path']);
    }
});

it('crops product photos to a square', function () {
    leaveMissing(1);
    Http::fake(['*' => Http::response(fakePhoto(1800, 1300))]);

    $this->artisan('app:fetch-seed-images')->assertSuccessful();

    $photo = Storage::disk('public')->get(SeedImageCatalog::downloads()[0]['path']);

    expect(array_slice(getimagesizefromstring($photo), 0, 2))->toBe([1200, 1200]);
});

it('skips images that were already downloaded', function () {
    leaveMissing(2);
    Http::fake(['*' => Http::response(fakePhoto(12, 8))]);

    $this->artisan('app:fetch-seed-images')->assertSuccessful();

    Http::assertSentCount(2);
    expect(Storage::disk('public')->get(SeedImageCatalog::downloads()[2]['path']))->toBe('already-here');
});

it('downloads existing images again with --force', function () {
    leaveMissing(0);
    Http::fake(['*' => Http::response(fakePhoto(12, 8))]);

    $this->artisan('app:fetch-seed-images', ['--force' => true])->assertSuccessful();

    expect(Storage::disk('public')->get(SeedImageCatalog::downloads()[0]['path']))->not->toBe('already-here');
});

it('fails and writes nothing when a photo cannot be used', function (string $body, int $status) {
    leaveMissing(1);
    Http::fake(['*' => Http::response($body, $status)]);

    $this->artisan('app:fetch-seed-images')->assertFailed();

    Storage::disk('public')->assertMissing(SeedImageCatalog::downloads()[0]['path']);
})->with([
    'no longer exists' => ['Not Found', 404],
    'not an image' => ['<html>challenge</html>', 200],
]);
