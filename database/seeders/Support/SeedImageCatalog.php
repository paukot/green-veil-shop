<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use Illuminate\Support\Str;

/**
 * Curated photography used for seeded storefront data.
 *
 * Product photos are listed per group in seed-photos.json with their source, creator and
 * licence; every one was reviewed for subject matter. `php artisan app:fetch-seed-images`
 * downloads them once to the public disk, and seeders reference the local copies, so seeded
 * data never depends on another site at render time.
 */
final class SeedImageCatalog
{
    /** Directory on the public disk that holds downloaded seed images. */
    public const DIRECTORY = 'seed';

    /** Groups with this prefix show an ingredient or scent, for products that have it in their name. */
    public const string INGREDIENT_PREFIX = 'ingredient-';

    /** Below this many photos a group also borrows from its parent. */
    public const int COMFORTABLE_GROUP_SIZE = 20;

    /**
     * Where a thin photo group borrows from.
     *
     * @var array<string, string>
     */
    public const array PARENTS = [
        'mist' => 'perfume',
        'lip-gloss' => 'lipstick',
        'lip-balm' => 'balm',
        'mascara' => 'makeup',
        'lashes' => 'mascara',
        'eyeliner' => 'makeup',
        'brow' => 'makeup',
        'lipstick' => 'makeup',
        'eyeshadow' => 'makeup',
        'foundation' => 'makeup',
        'powder' => 'makeup',
        'brushes' => 'makeup',
        'sponge' => 'brushes',
        'manicure' => 'nails',
        'cotton' => 'cleanser',
        'cleanser' => 'skincare',
        'serum' => 'skincare',
        'cream' => 'skincare',
        'balm' => 'cream',
        'face-mask' => 'skincare',
        'sunscreen' => 'skincare',
        'shampoo' => 'hair',
        'body-lotion' => 'cream',
        'hands' => 'body-lotion',
        'soap' => 'bath',
        'scrub' => 'bath',
    ];

    /**
     * Wide hero photography on Unsplash, keyed by the slide it illustrates.
     *
     * @var array<string, string>
     */
    public const SLIDES = [
        'skincare' => '1598440947619-2c35fc9aa908',
        'favourites' => '1617897903246-719242758050',
        'perfumes' => '1592945403244-b3fbafd7f539',
        'makeup' => '1596462502278-27bfdc403348',
    ];

    /**
     * Reviewed product photos by group.
     *
     * @return array<string, list<array{url: string, page: string, creator: ?string, license: string}>>
     */
    public static function photos(): array
    {
        static $photos = null;

        return $photos ??= json_decode((string) file_get_contents(__DIR__.'/seed-photos.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Public-disk paths of a group's own photos. Named after the source, so a photo listed in
     * several groups is one file, and editing the list never points a file at another picture.
     *
     * @return list<string>
     */
    public static function productPaths(string $group): array
    {
        return array_map(
            fn (array $photo): string => sprintf('%s/products/%s.jpg', self::DIRECTORY, hash('xxh3', $photo['url'])),
            self::photos()[$group] ?? [],
        );
    }

    /**
     * Photo groups of the ingredients a product name mentions, matched on whole words.
     *
     * @return list<string>
     */
    public static function ingredientGroups(string $productName): array
    {
        $words = '-'.Str::slug($productName).'-';

        return array_values(array_filter(
            array_keys(self::photos()),
            fn (string $group): bool => str_starts_with($group, self::INGREDIENT_PREFIX)
                && str_contains($words, '-'.Str::after($group, self::INGREDIENT_PREFIX).'-'),
        ));
    }

    /** Public-disk path of a hero slide photo. */
    public static function slidePath(string $slide): string
    {
        return sprintf('%s/slider/%s.jpg', self::DIRECTORY, $slide);
    }

    /**
     * Every file to download: its public-disk path, its source URL and the size to crop it to.
     *
     * @return list<array{path: string, url: string, width: int, height: int}>
     */
    public static function downloads(): array
    {
        $downloads = [];

        foreach (self::photos() as $group => $photos) {
            foreach (self::productPaths($group) as $index => $path) {
                $downloads[$path] = ['path' => $path, 'url' => $photos[$index]['url'], 'width' => 1200, 'height' => 1200];
            }
        }

        foreach (self::SLIDES as $slide => $photoId) {
            $downloads[] = [
                'path' => self::slidePath($slide),
                'url' => "https://images.unsplash.com/photo-{$photoId}?auto=format&fit=crop&fm=jpg&q=80&w=1920&h=1080",
                'width' => 1920,
                'height' => 1080,
            ];
        }

        return array_values($downloads);
    }
}
