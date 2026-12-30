<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Hands seeders local image paths that exist on the public disk.
 *
 * Pools only contain downloaded files (see app:fetch-seed-images). When nothing has been
 * downloaded, picks return null and the storefront shows its placeholder rather than a
 * broken image.
 */
final class SeedImages
{
    /** @var array<string, list<string>> */
    private array $pools = [];

    public function __construct(
        private readonly Filesystem $disk,
    ) {}

    public static function make(): self
    {
        return new self(Storage::disk('public'));
    }

    /**
     * Downloaded photos for a group. A thin group is topped up from its parent, own photos first.
     *
     * @return list<string>
     */
    public function pool(string $group): array
    {
        if (isset($this->pools[$group])) {
            return $this->pools[$group];
        }

        $pool = array_values(array_filter(SeedImageCatalog::productPaths($group), $this->disk->exists(...)));
        $parent = SeedImageCatalog::PARENTS[$group] ?? null;

        if ($parent !== null && count($pool) < SeedImageCatalog::COMFORTABLE_GROUP_SIZE) {
            $borrowed = array_diff($this->pool($parent), $pool);
            $pool = [...$pool, ...array_slice(array_values($borrowed), 0, SeedImageCatalog::COMFORTABLE_GROUP_SIZE - count($pool))];
        }

        return $this->pools[$group] = $pool;
    }

    /**
     * The photo at a position in a group, starting over when positions run past its end, so
     * neighbouring positions never share one.
     */
    public function photo(string $group, int $position): ?string
    {
        $pool = $this->pool($group);

        return $pool === [] ? null : $pool[$position % count($pool)];
    }

    /**
     * Distinct photos to show next to a product's main image, varied by the seed. Ends with one
     * photo of each ingredient the product name mentions.
     *
     * @return list<string>
     */
    public function gallery(string $group, string $productName, ?string $mainImage, int $seed, int $count): array
    {
        $offset = crc32((string) $seed);
        $others = array_values(array_diff($this->pool($group), [$mainImage]));
        $start = $others === [] ? 0 : $offset % count($others);
        $photos = array_slice([...array_slice($others, $start), ...array_slice($others, 0, $start)], 0, $count);

        foreach (SeedImageCatalog::ingredientGroups($productName) as $ingredient) {
            $photos[] = $this->photo($ingredient, $offset);
        }

        return array_values(array_unique(array_diff(array_filter($photos), [$mainImage])));
    }

    public function slideImage(string $slide): ?string
    {
        $path = SeedImageCatalog::slidePath($slide);

        return $this->disk->exists($path) ? $path : null;
    }

    /**
     * Write a wordmark logo for a brand and return its public-disk path.
     */
    public function brandLogo(string $brandName): string
    {
        $path = 'brands/'.Str::slug($brandName).'.svg';
        $hue = crc32($brandName) % 360;
        $name = htmlspecialchars($brandName, ENT_XML1 | ENT_QUOTES);
        $fontSize = mb_strlen($brandName) > 16 ? 22 : 28;

        $this->disk->put($path, <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="320" height="160" viewBox="0 0 320 160">
              <rect width="320" height="160" rx="24" fill="hsl({$hue}, 32%, 94%)"/>
              <text x="160" y="80" fill="hsl({$hue}, 28%, 28%)" font-family="Georgia, 'Times New Roman', serif" font-size="{$fontSize}" text-anchor="middle" dominant-baseline="central">{$name}</text>
            </svg>
            SVG);

        return $path;
    }
}
