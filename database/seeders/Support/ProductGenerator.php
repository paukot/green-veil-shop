<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use Generator;
use Illuminate\Support\Str;

/**
 * Combines ProductCatalogue definitions with brands into distinct demo products.
 *
 * Needs no database and uses no randomness: the same brands and count always give the same
 * products. Categories take turns, so any first N products already cover the whole shop.
 *
 * @phpstan-import-type Definition from ProductCatalogue
 *
 * @phpstan-type Brand array{name: string, country: string, class: string, series: array<string, list<string>>}
 * @phpstan-type GeneratedProduct array{
 *     category: string, brand: string, position: int, product: array<string, mixed>,
 *     variants: list<array<string, mixed>>, skin_types: list<string>, hair_types: list<string>,
 *     effects: list<string>, ingredients: list<string>, claims: list<string>,
 * }
 */
final class ProductGenerator
{
    /** Price level by brand classification, in percent. */
    private const array PRICE_LEVELS = [
        'drugstore' => 80,
        'k_beauty' => 95,
        'dermocosmetic' => 100,
        'natural_organic' => 110,
        'professional' => 120,
        'luxury' => 165,
    ];

    private const array CUSTOMARY_CENTS = [0, 49, 90, 99];

    /** @var array<string, list<array{brand: Brand, series: string}>> section => every line sold in it */
    private array $linesBySection = [];

    /**
     * @param  list<Brand>  $brands
     */
    public function __construct(array $brands)
    {
        foreach ($brands as $brand) {
            foreach ($brand['series'] as $sections => $names) {
                foreach (explode(' ', $sections) as $section) {
                    foreach ($names as $series) {
                        $this->linesBySection[$section][] = ['brand' => $brand, 'series' => $series];
                    }
                }
            }
        }
    }

    /**
     * @return Generator<int, GeneratedProduct> keyed by product number, from 1
     */
    public function generate(int $count): Generator
    {
        $slugs = array_keys(ProductCatalogue::CATEGORIES);

        for ($number = 1; $number <= $count; $number++) {
            $slug = $slugs[($number - 1) % count($slugs)];

            yield $number => $this->product($number, $slug, position: intdiv($number - 1, count($slugs)));
        }
    }

    /** How many distinct products a category can offer before names would repeat. */
    public function capacity(string $slug): int
    {
        $category = ProductCatalogue::category($slug);

        return count($this->linesBySection[$category['section']] ?? [])
            * count($category['types'])
            * count(ProductCatalogue::TRAITS[$category['traits']]['items']);
    }

    /**
     * @return GeneratedProduct
     */
    private function product(int $number, string $slug, int $position): array
    {
        $category = ProductCatalogue::category($slug);
        $traits = ProductCatalogue::TRAITS[$category['traits']];
        ['line' => $line, 'type' => $type, 'trait' => $traitIndex] = $this->combination($slug, $category, $position);

        [$trait, $ingredient] = array_is_list($traits['items'])
            ? [$traits['items'][$traitIndex], null]
            : [array_keys($traits['items'])[$traitIndex], array_values($traits['items'])[$traitIndex]];

        ['brand' => $brand, 'series' => $series] = $line;
        $name = "{$brand['name']} {$series} {$trait} {$type}";
        $sku = sprintf('GV-%s-%05d', strtoupper(substr($category['section'], 0, 3)), $number);

        $does = $this->pick($category['does'], $number, 'does');
        $traitText = self::lower($trait);
        $phrase = strtr($traits['phrase'], ['{trait}' => $traitText, '{type}' => self::lower($type)]);
        $phrase = str_replace('{a}', self::article(substr($phrase, 4)), $phrase);
        $about = str_replace('{trait}', $traitText, $traits['about']);

        return [
            'category' => $slug,
            'brand' => $brand['name'],
            'position' => $position,
            'product' => [
                'series' => $series,
                'slug' => Str::slug("{$name}-{$number}"),
                'volume' => $category['sizes'][self::defaultSize($category)][0],
                'unit' => $category['unit'],
                'unit_price_base_amount' => $category['unit'] === 'pcs' ? 1 : 100,
                'classification' => $brand['class'],
                'gender' => $category['gender'],
                'age_range' => in_array('anti-aging', $category['effects'], true) ? $this->pick(['30+', '40+', 'all'], $number, 'age') : 'all',
                'formula_type' => $category['section'] === 'tools' ? null : $category['formula'],
                'spf' => $category['spf'],
                'custom_characteristics' => json_encode([$traits['label'] => $trait, 'Type' => $type], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'inci_list' => str_replace('{active}', $ingredient === null ? '' : Str::headline($ingredient).', ', ProductCatalogue::INCI[$category['inci']]),
                'how_to_use' => $category['use'],
                'warnings' => $category['warnings'],
                'manufactured_in' => $brand['country'],
                'pao_months' => $category['pao'],
                'responsible_person' => "{$brand['name']} (demo listing), Green Veil, Poland",
                'is_active' => true,
                'is_featured' => $number <= 150,
                'sort_order' => $number % 100,
                'name' => $name,
                'short_description' => ucfirst("{$phrase} that {$does}."),
                'description' => ucfirst("{$phrase} from the {$series} line by {$brand['name']}. It {$does}. {$about} {$category['use']}"),
                'meta_title' => "{$name} | Green Veil",
                'meta_description' => ucfirst("{$phrase} by {$brand['name']} that {$does}. Order online at Green Veil."),
            ],
            'variants' => $this->variants($number, $sku, $category, $brand['class']),
            'skin_types' => $this->some($category['skin'], $number, 'skin', 2),
            'hair_types' => $this->some($category['hair'], $number, 'hair', 2),
            'effects' => $this->some($category['effects'], $number, 'effect', 2),
            'ingredients' => $ingredient === null ? [] : [$ingredient],
            'claims' => $this->some($category['claims'], $number, 'claim', 3),
        ];
    }

    /**
     * The line, type and trait for a category's nth product.
     *
     * Every combination is numbered, and a stride that shares no factor with the total walks
     * through all of them once, so names never repeat and neighbours differ in every part.
     *
     * @param  Definition  $category
     * @return array{line: array{brand: Brand, series: string}, type: string, trait: int}
     */
    private function combination(string $slug, array $category, int $position): array
    {
        $total = $this->capacity($slug);

        if ($position >= $total) {
            throw new \LengthException("Category [{$slug}] has only {$total} distinct products. Add types, traits or brands.");
        }

        $stride = max(1, (int) round($total * 0.618));
        while (self::greatestCommonDivisor($stride, $total) !== 1) {
            $stride++;
        }

        $index = (crc32($slug) + $position * $stride) % $total;
        $lines = $this->linesBySection[$category['section']];
        $types = $category['types'];

        $line = $lines[$index % count($lines)];
        $index = intdiv($index, count($lines));

        return ['line' => $line, 'type' => $types[$index % count($types)], 'trait' => intdiv($index, count($types))];
    }

    /**
     * Shades for colour products, otherwise one variant per size.
     *
     * @param  Definition  $category
     * @return list<array<string, mixed>>
     */
    private function variants(int $number, string $sku, array $category, string $brandClass): array
    {
        [$from, $to] = $category['price'];
        $price = intdiv(($from + self::hash($number, 'price') % ($to - $from + 1)) * self::PRICE_LEVELS[$brandClass], 100);
        $onOffer = $number % 3 === 0;
        $soldOut = $number % 15 === 0;

        $options = $category['palette'] === null
            ? $this->sizeOptions($category)
            : $this->shadeOptions($number, ProductCatalogue::PALETTES[$category['palette']]);

        $variants = [];
        foreach ($options as $index => $option) {
            $variantPrice = self::customaryPrice(intdiv($price * $option['percent'], 100));

            $variants[] = [
                'name' => $option['name'],
                'variant_type' => $option['hex'] === null ? 'size' : 'color',
                'color_hex' => $option['hex'],
                'sku' => count($options) === 1 ? $sku : "{$sku}-".Str::upper(Str::slug($option['name'])),
                'barcode' => sprintf('590%08d%02d', $number, $index),
                'price_cents' => $variantPrice,
                'compare_at_price_cents' => $onOffer ? self::customaryPrice(intdiv($variantPrice * 125, 100)) : null,
                'stock_quantity' => $soldOut ? 0 : self::hash($number, "stock{$index}") % 120 + 3,
                'track_inventory' => true,
                'is_active' => true,
                'is_default' => $index === ($category['palette'] === null ? self::defaultSize($category) : 0),
                'image' => null,
                'sort_order' => $index,
            ];
        }

        return $variants;
    }

    /**
     * @param  Definition  $category
     * @return list<array{name: string, hex: null, percent: int}>
     */
    private function sizeOptions(array $category): array
    {
        return array_map(
            fn (array $size): array => ['name' => "{$size[0]} {$category['unit']}", 'hex' => null, 'percent' => $size[1]],
            $category['sizes'],
        );
    }

    /**
     * Between 3 and 10 shades spread across the palette, numbered by their place in it.
     *
     * @param  array<string, string>  $palette
     * @return list<array{name: string, hex: string, percent: int}>
     */
    private function shadeOptions(int $number, array $palette): array
    {
        $wanted = min(count($palette), 3 + self::hash($number, 'shades') % 8);
        $names = array_keys($palette);
        $start = self::hash($number, 'palette') % count($names);

        $places = array_map(
            fn (int $index): int => ($start + intdiv($index * count($names), $wanted)) % count($names),
            range(0, $wanted - 1),
        );
        sort($places);

        return array_map(fn (int $place): array => [
            'name' => sprintf('%02d %s', $place + 1, $names[$place]),
            'hex' => $palette[$names[$place]],
            'percent' => 100,
        ], $places);
    }

    /** @param  Definition  $category */
    private static function defaultSize(array $category): int
    {
        return intdiv(count($category['sizes']) - 1, 2);
    }

    /** The nearest price a shop would print, such as 12.49 or 12.90. */
    private static function customaryPrice(int $cents): int
    {
        return intdiv($cents, 100) * 100 + self::CUSTOMARY_CENTS[intdiv($cents % 100, 25)];
    }

    /** Lowercase for running text, leaving abbreviations such as SPF, BB and the C of Vitamin C. */
    private static function lower(string $text): string
    {
        return (string) preg_replace_callback('/\p{Lu}\p{Ll}+/u', fn (array $word): string => mb_strtolower($word[0]), $text);
    }

    private static function article(string $phrase): string
    {
        return preg_match('/^(?!uni|uv)([aeiou]|led\b)/i', $phrase) === 1 ? 'an' : 'a';
    }

    /**
     * @template T
     *
     * @param  non-empty-list<T>  $options
     * @return T
     */
    private function pick(array $options, int $number, string $salt): mixed
    {
        return $options[self::hash($number, $salt) % count($options)];
    }

    /**
     * Up to $count neighbouring options, starting at a point that differs per product.
     *
     * @param  list<string>  $options
     * @return list<string>
     */
    private function some(array $options, int $number, string $salt, int $count): array
    {
        if ($options === []) {
            return [];
        }

        $start = self::hash($number, $salt) % count($options);

        return array_slice([...array_slice($options, $start), ...array_slice($options, 0, $start)], 0, $count);
    }

    private static function hash(int $number, string $salt): int
    {
        return crc32("{$salt}:{$number}");
    }

    private static function greatestCommonDivisor(int $a, int $b): int
    {
        return $b === 0 ? $a : self::greatestCommonDivisor($b, $a % $b);
    }
}
