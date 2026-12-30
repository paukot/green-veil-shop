<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

/**
 * What the demo shop sells: one short definition per leaf category.
 *
 * Whatever a department's products share sits in SECTIONS. CATEGORIES only adds what differs,
 * and points at shared TRAITS, PALETTES and INCI lists by name. ProductGenerator combines
 * these with the brands in BrandSeeder, so a new product type is one more word in a list.
 *
 * @phpstan-type Definition array{
 *     section: string, types: list<string>, traits: string, photos: string, does: non-empty-list<string>,
 *     use: string, warnings: string, inci: string, formula: string, sizes: list<array{0: int|float, 1: int}>,
 *     unit: string, price: array{0: int, 1: int}, pao: int, gender: string, spf: string, palette: ?string,
 *     skin: list<string>, hair: list<string>, effects: list<string>, claims: list<string>, extra: ?string,
 * }
 */
final class ProductCatalogue
{
    private const array DEFAULTS = [
        'warnings' => 'For external use only. Stop using it if irritation occurs. Store between 5°C and 25°C.',
        'unit' => 'ml',
        'pao' => 12,
        'gender' => 'unisex',
        'spf' => 'none',
        'palette' => null,
        'skin' => ['all-skin-types'],
        'hair' => [],
        'claims' => ['vegan', 'cruelty-free', 'dermatologist-tested', 'paraben-free', 'microplastic-free'],
        'extra' => null,
    ];

    /** Shared by every category of a section. Brands declare which sections they sell in. */
    public const array SECTIONS = [
        'perfumes' => [
            'warnings' => 'Flammable. Keep away from heat and flames. Avoid spraying near the eyes or on broken skin.',
            'inci' => 'perfume', 'pao' => 36, 'formula' => 'spray', 'traits' => 'scent', 'photos' => 'perfume',
            'effects' => ['long-lasting'], 'claims' => ['vegan', 'cruelty-free', 'paraben-free'],
            'use' => 'Apply to pulse points such as the wrists and neck. Let it dry without rubbing.',
        ],
        'lips' => [
            'gender' => 'women', 'inci' => 'wax', 'traits' => 'lip-finish', 'photos' => 'lipstick', 'formula' => 'stick',
            'effects' => ['long-lasting', 'moisturizing', 'nourishing'],
            'claims' => ['vegan', 'cruelty-free', 'paraben-free', 'fragrance-free', 'dermatologist-tested'],
            'use' => 'Start at the centre of the lips and work outwards. Add a second layer for stronger colour.',
        ],
        'eyes' => [
            'gender' => 'women', 'pao' => 6, 'inci' => 'powder', 'traits' => 'eye-finish', 'photos' => 'eyeshadow', 'formula' => 'powder',
            'skin' => ['all-skin-types', 'sensitive-eyes'], 'effects' => ['long-lasting', 'waterproof', 'radiance-glow'],
            'claims' => ['ophthalmologist-tested', 'cruelty-free', 'vegan', 'fragrance-free', 'hypoallergenic'],
            'warnings' => 'Avoid direct contact with the eyes. Rinse with water if it gets in. Do not share eye products.',
            'use' => 'Apply to clean, dry lids and build up colour in thin layers.',
        ],
        'brows' => [
            'gender' => 'women', 'pao' => 12, 'inci' => 'wax', 'traits' => 'brow-finish', 'photos' => 'brow', 'formula' => 'stick',
            'palette' => 'brow', 'effects' => ['long-lasting', 'waterproof', 'volumizing'],
            'claims' => ['cruelty-free', 'vegan', 'fragrance-free', 'ophthalmologist-tested'],
            'use' => 'Brush the brows up, fill sparse areas with short strokes, then brush through to blend.',
        ],
        'face' => [
            'gender' => 'women', 'inci' => 'foundation', 'traits' => 'base-finish', 'photos' => 'foundation', 'formula' => 'cream',
            'skin' => ['all-skin-types', 'combination', 'dry', 'oily', 'normal'], 'effects' => ['long-lasting', 'mattifying', 'radiance-glow'],
            'claims' => ['non-comedogenic', 'cruelty-free', 'vegan', 'dermatologist-tested', 'fragrance-free'],
            'use' => 'Work a small amount outwards from the centre of the face with a brush, sponge or fingertips.',
        ],
        'removal' => [
            'inci' => 'cleanser', 'traits' => 'gentle-active', 'photos' => 'cleanser', 'formula' => 'liquid',
            'skin' => ['all-skin-types', 'sensitive', 'dry', 'combination', 'sensitive-eyes'], 'effects' => ['cleansing', 'soothing', 'moisturizing'],
            'claims' => ['ophthalmologist-tested', 'fragrance-free', 'alcohol-free', 'vegan', 'hypoallergenic'],
            'use' => 'Sweep or massage over the face and eyes until make-up lifts off. Rinse if you like.',
        ],
        'nails' => [
            'gender' => 'women', 'pao' => 24, 'inci' => 'nail', 'traits' => 'nail-finish', 'photos' => 'nails', 'formula' => 'liquid',
            'skin' => [], 'effects' => ['long-lasting', 'strengthening'], 'claims' => ['vegan', 'cruelty-free'],
            'warnings' => 'Flammable. Use in a ventilated room and keep away from flames and children.',
            'use' => 'Apply two thin coats to clean, dry nails and let each coat dry before the next.',
        ],
        'tools' => [
            'unit' => 'pcs', 'pao' => 36, 'inci' => 'tool', 'traits' => 'material', 'photos' => 'brushes', 'formula' => 'powder',
            'skin' => ['all-skin-types', 'sensitive'], 'effects' => ['long-lasting'], 'claims' => ['vegan', 'cruelty-free'],
            'warnings' => 'Wash before first use and at least once a week. Let it dry fully before storing.',
            'use' => 'Press or sweep product on in light layers. Wash with mild soap and dry flat.',
        ],
        'hair' => [
            'inci' => 'shampoo', 'traits' => 'hair-active', 'photos' => 'hair', 'formula' => 'cream', 'skin' => [],
            'hair' => ['all-hair-types', 'dry-dehydrated', 'damaged-brittle', 'fine-thinning', 'curly-wavy', 'color-treated', 'frizzy'],
            'effects' => ['strengthening', 'nourishing', 'radiance-glow', 'volumizing'],
            'claims' => ['silicone-free', 'vegan', 'cruelty-free', 'paraben-free', 'dermatologist-tested'],
            'use' => 'Work through damp hair from mid-lengths to ends. Leave for a minute, then rinse well.',
        ],
        'skincare' => [
            'inci' => 'emulsion', 'traits' => 'skin-active', 'photos' => 'cream', 'formula' => 'cream',
            'skin' => ['all-skin-types', 'dry', 'combination', 'oily', 'sensitive', 'mature', 'acne-prone', 'dehydrated'],
            'effects' => ['moisturizing', 'soothing', 'radiance-glow', 'firming', 'nourishing'],
            'claims' => ['dermatologist-tested', 'non-comedogenic', 'fragrance-free', 'vegan', 'cruelty-free', 'hypoallergenic'],
            'use' => 'Smooth over clean skin, avoiding the eyes. Use sunscreen in the morning.',
        ],
        'body' => [
            'inci' => 'emulsion', 'traits' => 'body-scent', 'photos' => 'body-lotion', 'formula' => 'cream',
            'skin' => ['all-skin-types', 'dry', 'very-dry', 'sensitive', 'normal'], 'effects' => ['moisturizing', 'nourishing', 'soothing', 'firming'],
            'claims' => ['dermatologist-tested', 'vegan', 'cruelty-free', 'paraben-free', 'organic-certified'],
            'use' => 'Massage into skin until absorbed, with extra on dry areas such as elbows and knees.',
        ],
        'men' => [
            'gender' => 'men', 'inci' => 'emulsion', 'traits' => 'men-scent', 'photos' => 'shaving', 'formula' => 'gel',
            'skin' => ['all-skin-types', 'sensitive', 'normal', 'oily'], 'effects' => ['soothing', 'moisturizing', 'cleansing'],
            'claims' => ['dermatologist-tested', 'vegan', 'cruelty-free', 'paraben-free'],
            'use' => 'Work into damp skin with your fingertips, then rinse with cool water.',
        ],
    ];

    /**
     * Leaf category slug => what it adds to its section.
     *
     * "sizes" are [amount, percentage of the base price]; more than one makes them variants.
     */
    public const array CATEGORIES = [
        // Perfumes
        'womens-perfumes' => ['section' => 'perfumes', 'gender' => 'women', 'traits' => 'floral-scent', 'types' => ['Eau de Parfum', 'Eau de Parfum Intense', 'Eau Florale'], 'does' => ['settles softly and stays close to the skin', 'moves from bright top notes to a warm base'], 'sizes' => [[30, 70], [50, 100], [100, 155]], 'price' => [3900, 11900]],
        'mens-fragrances' => ['section' => 'perfumes', 'gender' => 'men', 'traits' => 'men-scent', 'types' => ['Eau de Toilette', 'Cologne', 'Eau de Toilette Extreme'], 'does' => ['opens fresh and dries down to dry woods', 'wears cleanly from morning to evening'], 'sizes' => [[50, 75], [100, 100], [150, 135]], 'price' => [3500, 9900]],
        'unisex-perfumes' => ['section' => 'perfumes', 'types' => ['Unisex Eau de Parfum', 'Signature Eau de Parfum', 'Eau de Cologne'], 'does' => ['suits anyone and layers well with other scents', 'keeps a light trail through the day'], 'sizes' => [[30, 70], [50, 100], [100, 155]], 'price' => [3900, 10900]],
        'body-mists' => ['section' => 'perfumes', 'photos' => 'mist', 'traits' => 'body-scent', 'pao' => 24, 'types' => ['Body Mist', 'Hair & Body Mist', 'Scented Body Spray'], 'does' => ['leaves a light veil of scent on skin and hair', 'refreshes without feeling heavy'], 'sizes' => [[100, 65], [250, 100]], 'price' => [1200, 2900], 'use' => 'Spray over the body and hair from about 20 cm whenever you want a refresh.'],
        'niche-perfumes' => ['section' => 'perfumes', 'types' => ['Extrait de Parfum', 'Parfum Concentrate', 'Small-Batch Parfum'], 'does' => ['uses a high oil concentration, so one spray is enough', 'changes slowly over several hours'], 'sizes' => [[15, 45], [50, 100], [100, 160]], 'price' => [8900, 21900]],
        'solid-perfumes' => ['section' => 'perfumes', 'photos' => 'balm', 'inci' => 'balm', 'formula' => 'balm', 'unit' => 'g', 'types' => ['Solid Perfume', 'Pocket Perfume Balm', 'Perfume Stick'], 'does' => ['melts on contact and fits in a pocket', 'travels without spilling'], 'sizes' => [[10, 100]], 'price' => [1400, 3900], 'use' => 'Warm with a fingertip and dab on the wrists and neck.', 'warnings' => 'For external use only. Keep below 25°C, as the balm softens in heat.'],

        // Makeup: eyes
        'mascaras' => ['section' => 'eyes', 'photos' => 'mascara', 'inci' => 'mascara', 'formula' => 'cream', 'palette' => 'lash', 'traits' => 'lash-effect', 'types' => ['Mascara', 'Tubing Mascara', 'Waterproof Mascara', 'Washable Mascara'], 'does' => ['coats each lash without clumping', 'holds a curl and does not flake', 'reaches the short lashes at the corners'], 'effects' => ['volumizing', 'lengthening', 'lash-separation', 'waterproof'], 'sizes' => [[9, 100]], 'price' => [899, 2900], 'use' => 'Wiggle the brush from the roots to the tips. Add a second coat before the first dries.'],
        'mascara-primers' => ['section' => 'eyes', 'photos' => 'mascara', 'inci' => 'mascara', 'formula' => 'cream', 'traits' => 'lash-effect', 'types' => ['Mascara Primer', 'Lash Base Coat', 'Lash Primer'], 'does' => ['gives mascara something to grip', 'conditions lashes under colour'], 'effects' => ['volumizing', 'lengthening', 'strengthening'], 'sizes' => [[8, 100]], 'price' => [899, 2400], 'use' => 'Apply one coat to bare lashes, wait 30 seconds, then follow with mascara.'],
        'eyeshadow-primers' => ['section' => 'eyes', 'inci' => 'foundation', 'formula' => 'cream', 'traits' => 'base-finish', 'types' => ['Eyeshadow Primer', 'Eyelid Base', 'Shadow Primer Pot'], 'does' => ['evens out the lid and stops creasing', 'makes shadow colours show more clearly'], 'sizes' => [[7, 100]], 'price' => [790, 2200], 'use' => 'Pat a thin layer over the lid and let it set before applying shadow.'],
        'eyeshadows' => ['section' => 'eyes', 'palette' => 'eye', 'unit' => 'g', 'pao' => 24, 'types' => ['Single Eyeshadow', 'Eyeshadow Stick', 'Liquid Eyeshadow', 'Loose Eyeshadow Pigment'], 'does' => ['blends easily and builds from a wash to full colour', 'stays in place without falling onto the cheeks'], 'sizes' => [[2, 100]], 'price' => [590, 2200]],
        'eyeshadow-palettes' => ['section' => 'eyes', 'unit' => 'g', 'pao' => 24, 'traits' => 'palette-story', 'types' => ['Eyeshadow Palette', '9-Pan Eyeshadow Palette', '12-Pan Eyeshadow Palette', 'Eyeshadow Quad'], 'does' => ['pairs everyday mattes with a few brighter shades', 'covers a full look from base to liner'], 'sizes' => [[12, 100]], 'price' => [1490, 5400]],
        'eye-pencils' => ['section' => 'eyes', 'photos' => 'eyeliner', 'inci' => 'wax', 'formula' => 'stick', 'palette' => 'liner', 'unit' => 'g', 'types' => ['Eye Pencil', 'Kohl Pencil', 'Gel Eye Pencil', 'Smoky Eye Crayon'], 'does' => ['glides along the lash line without tugging', 'smudges for a minute, then sets'], 'sizes' => [[1.2, 100]], 'price' => [490, 1900], 'use' => 'Draw along the lash line in short strokes. Smudge straight away for a softer look.'],
        'eyeliners' => ['section' => 'eyes', 'photos' => 'eyeliner', 'inci' => 'mascara', 'formula' => 'liquid', 'palette' => 'liner', 'types' => ['Liquid Eyeliner', 'Eyeliner Pen', 'Pot Gel Eyeliner', 'Brush-Tip Eyeliner'], 'does' => ['draws a clean line in one pass', 'dries quickly and does not transfer to the lid'], 'sizes' => [[1.5, 100]], 'price' => [690, 2300], 'use' => 'Rest your hand on your cheek and draw from the inner corner outwards.'],
        'under-eye-concealers' => ['section' => 'face', 'palette' => 'complexion', 'types' => ['Under-Eye Concealer', 'Eye Brightener', 'Under-Eye Corrector Pen'], 'does' => ['softens dark circles without settling into lines', 'brightens the eye area with a thin layer'], 'sizes' => [[6, 100]], 'price' => [890, 2700], 'use' => 'Dot under the eye and tap in with a fingertip.'],
        'lash-brow-serums' => ['section' => 'eyes', 'photos' => 'mascara', 'inci' => 'serum', 'formula' => 'serum', 'traits' => 'growth-active', 'types' => ['Lash Serum', 'Brow Serum', 'Lash & Brow Conditioner'], 'does' => ['conditions lashes and brows that feel brittle', 'absorbs quickly before make-up'], 'effects' => ['strengthening', 'nourishing', 'lengthening'], 'sizes' => [[5, 100]], 'price' => [1490, 4900], 'use' => 'Brush along clean lash and brow lines once a day, in the evening.'],
        'false-lashes' => ['section' => 'eyes', 'photos' => 'lashes', 'inci' => 'tool', 'unit' => 'pcs', 'pao' => 24, 'traits' => 'lash-style', 'types' => ['Strip Lash Set', 'Half Lash Set', 'Cluster Lash Kit', 'Reusable Lash Pair'], 'does' => ['sits comfortably on a thin, flexible band', 'can be cleaned and worn again'], 'effects' => ['volumizing', 'lengthening'], 'sizes' => [[2, 100]], 'price' => [590, 1990], 'use' => 'Trim to fit, apply lash glue to the band, wait 30 seconds and press along the lash line.'],
        'lash-glue' => ['section' => 'eyes', 'photos' => 'lashes', 'inci' => 'mascara', 'formula' => 'liquid', 'traits' => 'hold', 'types' => ['Lash Glue', 'Lash Adhesive Pen', 'Brush-On Lash Glue'], 'does' => ['holds strip and cluster lashes all day', 'comes off with ordinary eye make-up remover'], 'effects' => ['long-lasting', 'waterproof'], 'sizes' => [[5, 100]], 'price' => [450, 1400], 'use' => 'Apply a thin line to the lash band, wait until tacky, then place.'],

        // Makeup: lips
        'lipsticks' => ['section' => 'lips', 'palette' => 'lip', 'unit' => 'g', 'pao' => 12, 'types' => ['Lipstick', 'Liquid Lipstick', 'Lip Crayon', 'Refillable Lipstick'], 'does' => ['gives full colour in one swipe', 'stays comfortable for hours', 'keeps its edge without feathering'], 'sizes' => [[3.5, 100]], 'price' => [690, 3400]],
        'lip-glosses' => ['section' => 'lips', 'photos' => 'lip-gloss', 'inci' => 'gloss', 'formula' => 'liquid', 'palette' => 'lip', 'traits' => 'gloss-finish', 'types' => ['Lip Gloss', 'Plumping Lip Gloss', 'Lip Lacquer', 'Tinted Lip Gloss'], 'does' => ['shines without feeling sticky', 'makes lips look fuller'], 'sizes' => [[6, 100]], 'price' => [590, 2600], 'use' => 'Apply on its own or over lipstick, starting at the centre.'],
        'lip-liners' => ['section' => 'lips', 'palette' => 'lip', 'unit' => 'g', 'pao' => 24, 'types' => ['Lip Liner', 'Automatic Lip Liner', 'Lip Contour Pencil'], 'does' => ['defines the edge and stops colour from bleeding', 'doubles as a base for lipstick'], 'sizes' => [[1.2, 100]], 'price' => [390, 1700], 'use' => 'Trace the natural lip line, then fill in lightly.'],
        'lip-balms' => ['section' => 'lips', 'photos' => 'lip-balm', 'inci' => 'balm', 'formula' => 'balm', 'gender' => 'unisex', 'traits' => 'balm-active', 'unit' => 'g', 'types' => ['Lip Balm', 'Overnight Lip Balm', 'Lip Butter', 'Lip Balm Stick'], 'does' => ['softens dry lips and keeps them comfortable', 'leaves a thin protective layer against wind and cold'], 'effects' => ['moisturizing', 'nourishing', 'soothing'], 'sizes' => [[4.5, 60], [10, 100]], 'price' => [590, 1900], 'use' => 'Apply as often as you need, and thickly before bed.'],
        'lip-oils' => ['section' => 'lips', 'photos' => 'lip-gloss', 'inci' => 'oil', 'formula' => 'oil', 'palette' => 'lip', 'traits' => 'oil-active', 'types' => ['Lip Oil', 'Tinted Lip Oil', 'Lip Oil Gloss'], 'does' => ['cushions lips with a sheer tint', 'feels light but lasts longer than a gloss'], 'effects' => ['nourishing', 'moisturizing', 'radiance-glow'], 'sizes' => [[5, 100]], 'price' => [790, 2900], 'use' => 'Glide over bare lips or on top of a balm.'],
        'lip-scrubs' => ['section' => 'lips', 'photos' => 'lip-balm', 'inci' => 'scrub', 'formula' => 'scrub', 'gender' => 'unisex', 'traits' => 'balm-active', 'unit' => 'g', 'types' => ['Lip Scrub', 'Sugar Lip Polish', 'Lip Mask'], 'does' => ['smooths flaky lips before colour', 'leaves lips soft, not raw'], 'effects' => ['moisturizing', 'nourishing', 'soothing'], 'sizes' => [[15, 100]], 'price' => [590, 1800], 'use' => 'Massage gently for 30 seconds once or twice a week, then wipe off.'],

        // Makeup: brows
        'brow-pencils' => ['section' => 'brows', 'unit' => 'g', 'types' => ['Brow Pencil', 'Fine-Tip Brow Pencil', 'Dual-Ended Brow Pencil'], 'does' => ['draws strokes as fine as real hairs', 'comes with a spoolie to blend'], 'sizes' => [[0.8, 100]], 'price' => [590, 2200]],
        'brow-gels' => ['section' => 'brows', 'inci' => 'mascara', 'formula' => 'gel', 'types' => ['Brow Gel', 'Tinted Brow Gel', 'Laminating Brow Gel'], 'does' => ['sets brows in place without stiffness', 'adds a little colour and texture'], 'sizes' => [[6, 100]], 'price' => [690, 2400], 'use' => 'Brush upwards through the brows and shape before it sets.'],
        'brow-pomades' => ['section' => 'brows', 'formula' => 'cream', 'unit' => 'g', 'types' => ['Brow Pomade', 'Brow Cream', 'Brow Sculpting Wax'], 'does' => ['shapes and fills in one step', 'lasts through heat and humidity'], 'sizes' => [[4, 100]], 'price' => [790, 2400], 'use' => 'Pick up a little on an angled brush and apply in short strokes.'],
        'brow-powders' => ['section' => 'brows', 'inci' => 'powder', 'formula' => 'powder', 'unit' => 'g', 'pao' => 24, 'types' => ['Brow Powder', 'Brow Powder Duo', 'Brow Shading Powder'], 'does' => ['fills gaps softly for a natural look', 'blends without hard edges'], 'sizes' => [[3, 100]], 'price' => [690, 2100], 'use' => 'Tap off the excess and brush through sparse areas.'],

        // Makeup: face
        'foundations' => ['section' => 'face', 'palette' => 'complexion', 'types' => ['Foundation', 'Serum Foundation', 'Stick Foundation', 'Longwear Foundation'], 'does' => ['evens out skin and still looks like skin', 'builds from light to medium cover', 'stays put without drying'], 'sizes' => [[30, 100]], 'price' => [1190, 4900]],
        'concealers' => ['section' => 'face', 'palette' => 'complexion', 'types' => ['Concealer', 'Liquid Concealer', 'Colour Corrector', 'Concealer Stick'], 'does' => ['covers blemishes and redness with a small dot', 'blends into foundation without a visible edge'], 'sizes' => [[8, 100]], 'price' => [790, 2900], 'use' => 'Dab on where you need it and tap the edges to blend.'],
        'bb-cc-creams' => ['section' => 'face', 'palette' => 'complexion', 'spf' => 'SPF 20', 'types' => ['BB Cream', 'CC Cream', 'Skin Tint', 'Tinted Moisturiser'], 'does' => ['evens skin tone with a sheer layer', 'replaces moisturiser and light foundation on busy mornings'], 'effects' => ['moisturizing', 'radiance-glow', 'long-lasting'], 'sizes' => [[40, 100]], 'price' => [990, 3500]],
        'face-powders' => ['section' => 'face', 'photos' => 'powder', 'inci' => 'powder', 'formula' => 'powder', 'palette' => 'complexion', 'traits' => 'powder-finish', 'unit' => 'g', 'pao' => 24, 'types' => ['Pressed Powder', 'Loose Setting Powder', 'Compact Powder'], 'does' => ['takes down shine without looking flat', 'sets make-up so it lasts'], 'effects' => ['mattifying', 'long-lasting'], 'sizes' => [[9, 100]], 'price' => [890, 3900], 'use' => 'Press onto the T-zone with a puff, or dust all over with a large brush.'],
        'blushes' => ['section' => 'face', 'photos' => 'powder', 'inci' => 'powder', 'formula' => 'powder', 'palette' => 'cheek', 'traits' => 'powder-finish', 'unit' => 'g', 'pao' => 24, 'types' => ['Powder Blush', 'Cream Blush', 'Blush Stick', 'Baked Blush'], 'does' => ['adds a fresh flush that blends in seconds', 'layers well without going patchy'], 'effects' => ['radiance-glow', 'long-lasting'], 'sizes' => [[5, 100]], 'price' => [790, 3200], 'use' => 'Smile lightly and blend from the apples of the cheeks towards the temples.'],
        'bronzers' => ['section' => 'face', 'photos' => 'powder', 'inci' => 'powder', 'formula' => 'powder', 'palette' => 'bronze', 'traits' => 'powder-finish', 'unit' => 'g', 'pao' => 24, 'types' => ['Bronzer', 'Cream Bronzer', 'Contour Stick', 'Contour Powder'], 'does' => ['warms up the face without turning orange', 'shapes cheekbones and jaw softly'], 'effects' => ['radiance-glow', 'long-lasting'], 'sizes' => [[9, 100]], 'price' => [890, 3700], 'use' => 'Sweep where the sun would hit: forehead, cheekbones and bridge of the nose.'],
        'highlighters' => ['section' => 'face', 'photos' => 'powder', 'inci' => 'powder', 'formula' => 'powder', 'palette' => 'glow', 'traits' => 'glow-finish', 'unit' => 'g', 'pao' => 24, 'types' => ['Highlighter', 'Liquid Highlighter', 'Highlighter Stick', 'Illuminating Drops'], 'does' => ['catches the light without visible glitter', 'melts into skin for a wet-look sheen'], 'effects' => ['radiance-glow'], 'sizes' => [[6, 100]], 'price' => [890, 3600], 'use' => 'Tap onto the high points of the face with a fingertip or small brush.'],
        'face-primers' => ['section' => 'face', 'photos' => 'cream', 'traits' => 'primer-effect', 'types' => ['Face Primer', 'Pore Primer', 'Make-up Base'], 'does' => ['smooths the surface so make-up goes on evenly', 'helps foundation last'], 'effects' => ['mattifying', 'long-lasting', 'moisturizing'], 'sizes' => [[30, 100]], 'price' => [990, 3600], 'use' => 'Press a pea-sized amount over moisturised skin and wait a minute before foundation.'],
        'setting-sprays' => ['section' => 'face', 'photos' => 'mist', 'inci' => 'mist', 'formula' => 'spray', 'traits' => 'primer-effect', 'types' => ['Setting Spray', 'Make-up Fixing Mist', 'Setting Mist'], 'does' => ['locks make-up in place with a fine mist', 'melts powder into the skin'], 'effects' => ['long-lasting', 'moisturizing'], 'sizes' => [[30, 45], [100, 100]], 'price' => [990, 3200], 'use' => 'Close your eyes and mist from arm’s length in an X and a T shape.'],

        // Makeup: removal
        'micellar-waters' => ['section' => 'removal', 'types' => ['Micellar Water', 'Micellar Cleansing Water', 'Micellar Milk'], 'does' => ['lifts off make-up without rinsing', 'leaves no sticky film'], 'sizes' => [[100, 45], [250, 100], [500, 160]], 'price' => [690, 1900]],
        'cleansing-balms' => ['section' => 'removal', 'photos' => 'balm', 'inci' => 'balm', 'formula' => 'balm', 'unit' => 'g', 'types' => ['Cleansing Balm', 'Melting Cleansing Balm', 'Make-up Melting Balm'], 'does' => ['turns from balm to oil to milk as you massage', 'dissolves long-wear make-up and sunscreen'], 'sizes' => [[100, 100]], 'price' => [1290, 3900], 'use' => 'Massage a scoop over dry skin, add water, then rinse.'],
        'cleansing-oils' => ['section' => 'removal', 'photos' => 'serum', 'inci' => 'oil', 'formula' => 'oil', 'types' => ['Cleansing Oil', 'Rinse-Off Cleansing Oil', 'Make-up Removing Oil'], 'does' => ['breaks down make-up and rinses clean', 'suits the first step of a double cleanse'], 'sizes' => [[150, 100]], 'price' => [1190, 3600], 'use' => 'Massage two pumps over a dry face, add water until milky, then rinse.'],
        'bi-phase-removers' => ['section' => 'removal', 'inci' => 'biphase', 'types' => ['Bi-Phase Remover', 'Two-Phase Eye Make-up Remover', 'Waterproof Make-up Remover'], 'does' => ['removes waterproof mascara without rubbing', 'combines a light oil with soothing water'], 'sizes' => [[125, 100]], 'price' => [690, 2400], 'use' => 'Shake well, hold a soaked pad over closed eyes for ten seconds, then wipe.'],
        'makeup-wipes' => ['section' => 'removal', 'photos' => 'cotton', 'unit' => 'pcs', 'pao' => 3, 'types' => ['Make-up Wipe Pack', 'Biodegradable Wipe Pack', 'Travel Wipe Pack'], 'does' => ['takes off a full face of make-up on the go', 'stays moist to the last wipe'], 'sizes' => [[25, 100]], 'price' => [290, 990], 'use' => 'Wipe gently from the centre outwards. Close the pack tightly after use.'],

        // Makeup: nails
        'nail-polishes' => ['section' => 'nails', 'palette' => 'nail', 'types' => ['Nail Polish', 'Quick-Dry Nail Polish', 'Breathable Nail Polish', 'Gel-Look Nail Polish'], 'does' => ['covers in two coats and dries smooth', 'resists chips for days'], 'sizes' => [[10, 100]], 'price' => [390, 1600]],
        'gel-polishes' => ['section' => 'nails', 'inci' => 'gel-nail', 'formula' => 'gel', 'palette' => 'nail', 'types' => ['UV Gel Polish', 'LED Gel Polish', 'Hybrid Gel Polish'], 'does' => ['cures hard under a lamp and keeps its shine for two weeks', 'levels itself for a smooth surface'], 'sizes' => [[7, 100]], 'price' => [590, 1900], 'use' => 'Apply thin coats and cure each one under a UV/LED lamp. Avoid contact with skin.', 'warnings' => 'May cause an allergic reaction. Avoid contact with skin and cure fully under a suitable lamp.'],
        'base-top-coats' => ['section' => 'nails', 'types' => ['Base Coat', 'Top Coat', '2-in-1 Base & Top Coat', 'Ridge-Filling Base Coat'], 'does' => ['protects the nail and helps colour last', 'seals polish and adds shine'], 'sizes' => [[10, 100]], 'price' => [450, 1700], 'use' => 'Use one coat under polish as a base, or over dry polish as a finish.'],
        'cuticle-care' => ['section' => 'nails', 'photos' => 'manicure', 'inci' => 'oil', 'formula' => 'oil', 'traits' => 'oil-active', 'gender' => 'unisex', 'types' => ['Cuticle Oil', 'Cuticle Oil Pen', 'Cuticle Balm'], 'does' => ['softens dry cuticles', 'keeps nails flexible so they split less'], 'effects' => ['nourishing', 'moisturizing', 'strengthening'], 'sizes' => [[10, 100]], 'price' => [450, 1800], 'use' => 'Massage a drop into each cuticle daily.', 'warnings' => 'For external use only. Keep out of reach of children.'],
        'nail-treatments' => ['section' => 'nails', 'photos' => 'manicure', 'traits' => 'growth-active', 'gender' => 'unisex', 'types' => ['Nail Strengthener', 'Nail Hardener', 'Nail Repair Treatment'], 'does' => ['supports soft or peeling nails', 'works under polish or on its own'], 'effects' => ['strengthening', 'nourishing'], 'sizes' => [[10, 100]], 'price' => [690, 2200], 'use' => 'Apply one coat every other day for two weeks, then once a week.'],
        'nail-polish-removers' => ['section' => 'nails', 'photos' => 'manicure', 'inci' => 'remover', 'traits' => 'gentle-active', 'gender' => 'unisex', 'types' => ['Nail Polish Remover', 'Acetone-Free Remover', 'Gel Polish Remover'], 'does' => ['removes dark shades without staining', 'is less drying than plain acetone'], 'effects' => ['cleansing'], 'sizes' => [[100, 100]], 'price' => [290, 990], 'use' => 'Hold a soaked pad on the nail for a few seconds, then wipe towards the tip.'],

        // Makeup: palettes and tools
        'makeup-palettes' => ['section' => 'face', 'photos' => 'eyeshadow', 'inci' => 'powder', 'formula' => 'powder', 'traits' => 'palette-story', 'unit' => 'g', 'pao' => 24, 'types' => ['Face Palette', 'Cheek Palette', 'All-in-One Palette', 'Travel Make-up Palette'], 'does' => ['holds cheek, eye and highlight shades in one case', 'replaces several compacts in a travel bag'], 'sizes' => [[18, 100]], 'price' => [1690, 5900], 'use' => 'Use the lighter shades to highlight and the deeper ones on cheeks and eyes.'],
        'makeup-brushes' => ['section' => 'tools', 'types' => ['Powder Brush', 'Foundation Brush', 'Eyeshadow Brush', 'Face Brush Set', 'Eye Brush Set'], 'does' => ['picks up and blends product evenly', 'keeps its shape wash after wash'], 'sizes' => [[1, 100]], 'price' => [590, 4900]],
        'makeup-sponges' => ['section' => 'tools', 'photos' => 'sponge', 'pao' => 3, 'traits' => 'sponge-material', 'types' => ['Make-up Sponge', 'Blending Sponge', 'Powder Puff', 'Sponge Duo'], 'does' => ['presses product into the skin without streaks', 'works damp for a sheer look or dry for cover'], 'sizes' => [[1, 100]], 'price' => [290, 1600]],

        // Hair
        'shampoos' => ['section' => 'hair', 'photos' => 'shampoo', 'formula' => 'liquid', 'types' => ['Shampoo', 'Repair Shampoo', 'Volume Shampoo', 'Daily Shampoo'], 'does' => ['cleans without stripping the lengths', 'rinses out easily and leaves hair light'], 'effects' => ['cleansing', 'strengthening', 'volumizing', 'nourishing'], 'sizes' => [[250, 100], [500, 165], [1000, 270]], 'price' => [690, 2400], 'use' => 'Massage into a wet scalp, lather and rinse. Repeat if needed.'],
        'conditioners' => ['section' => 'hair', 'photos' => 'shampoo', 'inci' => 'conditioner', 'types' => ['Conditioner', 'Detangling Conditioner', 'Smoothing Conditioner'], 'does' => ['untangles wet hair and cuts down frizz', 'adds softness without weight'], 'sizes' => [[200, 100], [500, 190]], 'price' => [690, 2400]],
        'hair-masks' => ['section' => 'hair', 'inci' => 'conditioner', 'formula' => 'mask', 'types' => ['Hair Mask', 'Overnight Hair Mask', 'Hair Butter Mask'], 'does' => ['feeds dry lengths in ten minutes', 'makes brittle ends feel smoother'], 'sizes' => [[200, 100]], 'price' => [990, 3600], 'use' => 'Apply to towel-dried lengths once a week, leave for ten minutes and rinse.'],
        'hair-oils-serums' => ['section' => 'hair', 'photos' => 'serum', 'inci' => 'oil', 'formula' => 'oil', 'types' => ['Hair Oil', 'Hair Serum', 'Split-End Serum'], 'does' => ['smooths flyaways and adds shine', 'seals the ends after styling'], 'sizes' => [[50, 100], [100, 170]], 'price' => [990, 3900], 'use' => 'Warm two drops between your palms and smooth over the ends.'],
        'leave-in-treatments' => ['section' => 'hair', 'inci' => 'conditioner', 'types' => ['Leave-In Conditioner', 'Leave-In Cream', 'Heat Protection Milk'], 'does' => ['protects hair before heat styling', 'keeps curls defined between washes'], 'sizes' => [[150, 100]], 'price' => [890, 3100], 'use' => 'Comb through damp hair and style as usual. Do not rinse.'],
        'scalp-care' => ['section' => 'hair', 'photos' => 'serum', 'inci' => 'serum', 'formula' => 'serum', 'traits' => 'scalp-active', 'types' => ['Scalp Serum', 'Scalp Scrub', 'Scalp Tonic'], 'does' => ['refreshes an itchy or tight scalp', 'clears product build-up at the roots'], 'hair' => ['oily-scalp', 'fine-thinning', 'all-hair-types'], 'effects' => ['soothing', 'cleansing', 'strengthening'], 'sizes' => [[60, 100]], 'price' => [1190, 3900], 'use' => 'Part the hair, apply to the scalp and massage for two minutes.'],
        'hair-styling' => ['section' => 'hair', 'inci' => 'styling', 'formula' => 'spray', 'traits' => 'hold', 'types' => ['Hairspray', 'Styling Mousse', 'Texturising Spray', 'Styling Cream'], 'does' => ['holds a style and brushes out cleanly', 'adds grip and body to fine hair'], 'effects' => ['volumizing', 'long-lasting'], 'sizes' => [[75, 45], [200, 100]], 'price' => [690, 2700], 'use' => 'Apply to dry or damp hair and shape with your fingers or a brush.'],

        // Skincare
        'cleansers' => ['section' => 'skincare', 'photos' => 'cleanser', 'inci' => 'cleanser', 'formula' => 'gel', 'types' => ['Gel Cleanser', 'Foaming Cleanser', 'Cream Cleanser', 'Face Wash'], 'does' => ['washes away the day without tightness', 'foams softly and rinses clean'], 'effects' => ['cleansing', 'soothing', 'mattifying'], 'sizes' => [[150, 100], [400, 200]], 'price' => [690, 2700], 'use' => 'Massage over damp skin morning and evening, then rinse.'],
        'toners-mists' => ['section' => 'skincare', 'photos' => 'mist', 'inci' => 'mist', 'formula' => 'liquid', 'types' => ['Face Toner', 'Essence Toner', 'Face Mist', 'Exfoliating Toner'], 'does' => ['preps skin for the next step', 'adds a layer of light moisture'], 'effects' => ['moisturizing', 'soothing', 'radiance-glow'], 'sizes' => [[150, 100]], 'price' => [790, 2900], 'use' => 'Pat into clean skin with your hands or a cotton pad.'],
        'face-serums' => ['section' => 'skincare', 'photos' => 'serum', 'inci' => 'serum', 'formula' => 'serum', 'types' => ['Face Serum', 'Concentrated Serum', 'Ampoule', 'Booster Drops'], 'does' => ['sinks in fast and layers under moisturiser', 'targets one concern with a simple formula'], 'effects' => ['radiance-glow', 'anti-aging', 'moisturizing', 'firming'], 'sizes' => [[30, 100], [50, 145]], 'price' => [990, 5900], 'use' => 'Press two or three drops into clean skin before moisturiser.'],
        'daily-moisturizers' => ['section' => 'skincare', 'types' => ['Day Cream', 'Moisturiser', 'Gel Cream', 'Water Cream'], 'does' => ['keeps skin comfortable all day', 'sits well under make-up'], 'sizes' => [[50, 100]], 'price' => [990, 4900], 'use' => 'Smooth over the face and neck every morning, followed by sunscreen.'],
        'night-creams' => ['section' => 'skincare', 'types' => ['Night Cream', 'Sleeping Balm', 'Overnight Cream', 'Recovery Night Balm'], 'does' => ['gives dry skin a richer layer overnight', 'leaves skin feeling rested by morning'], 'effects' => ['nourishing', 'anti-aging', 'firming', 'moisturizing'], 'sizes' => [[50, 100]], 'price' => [1290, 5900], 'use' => 'Massage into the face and neck as the last step in the evening.'],
        'eye-creams' => ['section' => 'skincare', 'types' => ['Eye Cream', 'Eye Gel', 'Eye Contour Cream', 'Cooling Eye Balm'], 'does' => ['softens the look of tired eyes', 'hydrates thin skin without heaviness'], 'skin' => ['all-skin-types', 'sensitive-eyes', 'mature', 'dehydrated'], 'effects' => ['anti-aging', 'firming', 'moisturizing'], 'sizes' => [[15, 100]], 'price' => [1190, 4900], 'use' => 'Tap a rice-grain amount along the orbital bone with your ring finger.'],
        'sunscreen-spf' => ['section' => 'skincare', 'photos' => 'sunscreen', 'inci' => 'sunscreen', 'spf' => 'SPF 50', 'types' => ['Sunscreen SPF 50', 'Sun Fluid SPF 50', 'Mineral Sunscreen SPF 50', 'Sun Gel SPF 50'], 'does' => ['protects against UVA and UVB with no white cast', 'dries down quickly under make-up'], 'effects' => ['moisturizing', 'soothing', 'waterproof'], 'sizes' => [[50, 100], [150, 190]], 'price' => [990, 3200], 'use' => 'Apply generously 15 minutes before sun. Reapply every two hours and after swimming.', 'warnings' => 'Do not stay in the sun too long, even with sunscreen. Keep babies and young children out of direct sunlight.'],
        'face-masks' => ['section' => 'skincare', 'photos' => 'face-mask', 'inci' => 'clay', 'formula' => 'mask', 'types' => ['Clay Mask', 'Hydrating Mask', 'Peel-Off Mask', 'Exfoliating Mask'], 'does' => ['refreshes dull skin in ten minutes', 'draws out excess oil without cracking'], 'effects' => ['cleansing', 'mattifying', 'radiance-glow', 'soothing'], 'sizes' => [[75, 100]], 'price' => [790, 3200], 'use' => 'Spread over clean skin, leave for ten minutes and rinse. Use once or twice a week.'],

        // Body care
        'shower-gels' => ['section' => 'body', 'photos' => 'soap', 'inci' => 'cleanser', 'formula' => 'gel', 'types' => ['Shower Gel', 'Body Wash', 'Shower Oil', 'Creamy Shower Foam'], 'does' => ['cleans gently and scents the whole bathroom', 'lathers well, even in hard water'], 'effects' => ['cleansing', 'moisturizing', 'soothing'], 'sizes' => [[250, 100], [500, 170]], 'price' => [450, 1900], 'use' => 'Lather over wet skin and rinse.'],
        'body-lotions' => ['section' => 'body', 'types' => ['Body Lotion', 'Body Milk', 'Body Moisturiser'], 'does' => ['absorbs quickly so you can get dressed', 'keeps skin soft until the next shower'], 'sizes' => [[200, 100], [400, 170]], 'price' => [690, 2700]],
        'body-butters' => ['section' => 'body', 'photos' => 'balm', 'inci' => 'balm', 'formula' => 'balm', 'types' => ['Body Butter', 'Whipped Body Butter', 'Body Balm'], 'does' => ['melts into very dry skin', 'leaves a soft layer that lasts all day'], 'sizes' => [[200, 100]], 'price' => [890, 3200]],
        'body-scrubs' => ['section' => 'body', 'photos' => 'scrub', 'inci' => 'scrub', 'formula' => 'scrub', 'unit' => 'g', 'types' => ['Body Scrub', 'Sugar Scrub', 'Salt Scrub', 'Body Polish'], 'does' => ['smooths rough patches and rinses clean', 'preps skin for lotion or shaving'], 'effects' => ['cleansing', 'nourishing', 'radiance-glow'], 'sizes' => [[250, 100]], 'price' => [790, 2900], 'use' => 'Massage over wet skin in circles, then rinse. Use once or twice a week.'],
        'bath-salts' => ['section' => 'body', 'photos' => 'bath', 'inci' => 'salt', 'formula' => 'powder', 'unit' => 'g', 'types' => ['Bath Salts', 'Bath Bomb', 'Magnesium Bath Flakes', 'Bath Soak'], 'does' => ['turns a bath into a slow evening', 'softens the water and scents the steam'], 'effects' => ['soothing', 'moisturizing'], 'sizes' => [[200, 100]], 'price' => [450, 2400], 'use' => 'Add to warm running water and soak for 20 minutes.'],
        'hand-foot-care' => ['section' => 'body', 'photos' => 'hands', 'types' => ['Hand Cream', 'Foot Cream', 'Hand Balm', 'Heel Balm'], 'does' => ['repairs dry, overwashed hands', 'absorbs without leaving prints on your phone'], 'sizes' => [[30, 50], [75, 100]], 'price' => [590, 2200], 'use' => 'Massage in after washing, and thickly overnight.'],
        'deodorants' => ['section' => 'body', 'photos' => 'mist', 'inci' => 'deodorant', 'formula' => 'stick', 'types' => ['Deodorant Stick', 'Roll-On Deodorant', 'Deodorant Cream', 'Natural Deodorant'], 'does' => ['keeps you fresh without aluminium salts', 'dries clear on dark clothes'], 'effects' => ['long-lasting', 'soothing'], 'sizes' => [[50, 100]], 'price' => [390, 1700], 'use' => 'Apply to clean, dry underarms and let it dry before dressing.'],

        // Men
        'shaving-beard' => ['section' => 'men', 'types' => ['Shaving Cream', 'Beard Oil', 'Beard Balm', 'After-Shave Balm', 'Shaving Soap'], 'does' => ['softens stubble and calms skin afterwards', 'keeps a beard soft and tidy'], 'sizes' => [[75, 100]], 'price' => [690, 2900], 'use' => 'Work into damp stubble or a clean beard with your fingertips.'],
        'mens-skincare' => ['section' => 'men', 'photos' => 'cream', 'traits' => 'skin-active', 'types' => ["Men's Face Cream", "Men's Face Wash", "Men's Face Scrub", "Men's Eye Roll-On"], 'does' => ['hydrates without shine', 'takes seconds to use in the morning'], 'sizes' => [[75, 100]], 'price' => [790, 3400]],
        'mens-hair' => ['section' => 'men', 'photos' => 'shaving', 'inci' => 'styling', 'traits' => 'hold', 'skin' => [], 'hair' => ['all-hair-types', 'fine-thinning', 'oily-scalp'], 'types' => ['Styling Clay', 'Matte Pomade', 'Hair Paste', 'Grooming Cream'], 'does' => ['gives hold you can restyle during the day', 'washes out with one shampoo'], 'effects' => ['volumizing', 'long-lasting'], 'sizes' => [[75, 100]], 'price' => [790, 2700], 'use' => 'Warm a little between your palms and work through dry hair.'],
        'mens-body' => ['section' => 'men', 'photos' => 'soap', 'inci' => 'cleanser', 'types' => ["Men's Body Wash", '3-in-1 Shower Gel', "Men's Soap Bar", "Men's Deodorant"], 'does' => ['wakes you up and rinses clean', 'works for hair, face and body'], 'sizes' => [[250, 100]], 'price' => [490, 1900]],
    ];

    /**
     * The part of a name that sets two similar products apart, and how to talk about it.
     *
     * "phrase" describes the product, with {a}, {trait} and {type} filled in; "about" is a
     * sentence for the long description. An item can name the ingredient it stands for.
     */
    public const array TRAITS = [
        'lip-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} formula feels light on the lips.', 'items' => ['Velvet Matte', 'Satin', 'Sheer', 'Cream', 'Soft Blur', 'Longwear']],
        'gloss-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} effect shows best over bare lips.', 'items' => ['Glass Shine', 'Pearl', 'Sheer', 'Shimmer', 'Mirror', 'Jelly']],
        'eye-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} texture is easy to control.', 'items' => ['Matte', 'Satin', 'Shimmer', 'Metallic', 'Velvet', 'Foiled']],
        'brow-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} result looks like your own brows, only fuller.', 'items' => ['Natural', 'Soft Matte', 'Feathered', 'Defined', 'Waterproof', 'Featherlight']],
        'base-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} result holds up in daylight.', 'items' => ['Soft Matte', 'Dewy', 'Luminous', 'Natural', 'Satin', 'Skin Blur']],
        'powder-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} texture is milled fine, so it does not sit on top of skin.', 'items' => ['Silky', 'Matte', 'Soft Focus', 'Satin', 'Airy', 'Radiant']],
        'glow-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} effect builds from subtle to strong.', 'items' => ['Champagne', 'Glass', 'Moonlit', 'Golden Hour', 'Pearl', 'Soft Glow']],
        'nail-finish' => ['label' => 'Finish', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} surface stays smooth to the touch.', 'items' => ['High Shine', 'Cream', 'Satin', 'Matte', 'Glossy', 'Pearl']],
        'lash-effect' => ['label' => 'Effect', 'phrase' => '{a} {trait} {type}', 'about' => 'Made for a {trait} look that you can build.', 'items' => ['Volume', 'Length', 'Lifted', 'Feathery', 'Full Fan', 'Defined']],
        'lash-style' => ['label' => 'Style', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} shape suits both day and evening.', 'items' => ['Wispy', 'Natural', 'Cat-Eye', 'Doll', 'Dramatic', 'Fluffy']],
        'palette-story' => ['label' => 'Colour story', 'phrase' => '{a} {type} in {trait} tones', 'about' => 'The {trait} shades were chosen to work together in any order.', 'items' => ['Rosewood', 'Desert Sand', 'Smoky Plum', 'Terracotta', 'Cool Taupe', 'Sunset', 'Forest', 'Mauve']],
        'primer-effect' => ['label' => 'Effect', 'phrase' => '{a} {trait} {type}', 'about' => 'The {trait} effect works with or without foundation.', 'items' => ['Mattifying', 'Hydrating', 'Illuminating', 'Blurring', 'Smoothing', 'Gripping']],
        'hold' => ['label' => 'Hold', 'phrase' => '{a} {trait} {type}', 'about' => 'Choose the {trait} version when that is all the grip you need.', 'items' => ['Flexible Hold', 'Strong Hold', 'All-Day', 'Light Hold', 'Clear', 'Extra Strong']],
        'material' => ['label' => 'Material', 'phrase' => '{a} {type} made with {trait}', 'about' => 'The {trait} is soft on the skin and easy to wash.', 'items' => ['Vegan Taklon', 'Birch Wood', 'Bamboo', 'Recycled Aluminium', 'Walnut Wood', 'Soft Synthetic Fibre']],
        'sponge-material' => ['label' => 'Material', 'phrase' => '{a} {type} made with {trait}', 'about' => 'The {trait} is soft on the skin and easy to wash.', 'items' => ['Latex-Free Foam', 'Plant Fibre', 'Microfibre Velvet', 'Konjac', 'Cotton Velour', 'Recycled Foam']],
        'scent' => ['label' => 'Scent', 'phrase' => '{a} {type} with notes of {trait}', 'about' => 'The {trait} accord stays recognisable from the first spray to the dry-down.', 'items' => ['Fig & Cedar', 'Bergamot & Musk', 'Black Tea & Leather', 'Saffron & Oud', 'Iris & Amber', 'Neroli & Sea Salt', 'Cardamom & Sandalwood', 'Vetiver & Grapefruit', 'Incense & Rose', 'Tonka & Tobacco']],
        'floral-scent' => ['label' => 'Scent', 'phrase' => '{a} {type} with notes of {trait}', 'about' => 'The {trait} accord stays recognisable from the first spray to the dry-down.', 'items' => ['Peony & White Musk', 'Jasmine & Vanilla', 'Rose & Patchouli', 'Orange Blossom & Honey', 'Tuberose & Coconut', 'Violet & Suede', 'Magnolia & Pear', 'Lily & Cashmere Wood', 'Cherry & Almond', 'Mimosa & Praline']],
        'body-scent' => ['label' => 'Scent', 'phrase' => '{a} {type} scented with {trait}', 'about' => 'The {trait} scent is clear in use and soft afterwards.', 'items' => ['Lavender & Oat' => 'aloe-vera', 'Coconut & Vanilla' => 'jojoba-oil', 'Sweet Orange & Shea' => 'shea-butter', 'Rose & Almond' => 'vitamin-e', 'Eucalyptus & Mint' => 'aloe-vera', 'Green Tea & Cucumber' => 'panthenol', 'Fig & Honey' => 'shea-butter', 'Sea Salt & Sage' => 'squalane']],
        'men-scent' => ['label' => 'Scent', 'phrase' => '{a} {type} scented with {trait}', 'about' => 'The {trait} scent is dry and clean rather than sweet.', 'items' => ['Cedar & Black Pepper' => 'panthenol', 'Vetiver & Lime' => 'aloe-vera', 'Sandalwood & Ginger' => 'jojoba-oil', 'Juniper & Mint' => 'tea-tree-oil', 'Leather & Bergamot' => 'panthenol', 'Pine & Amber' => 'argan-oil', 'Coffee & Oak' => 'caffeine', 'Sea Moss & Sage' => 'aloe-vera']],
        'skin-active' => ['label' => 'Key ingredient', 'phrase' => '{a} {type} with {trait}', 'about' => 'The {trait} was chosen for how skin feels after a few weeks of regular use.', 'items' => ['Hyaluronic Acid' => 'hyaluronic-acid', 'Niacinamide' => 'niacinamide', 'Vitamin C' => 'vitamin-c', 'Retinol' => 'retinol', 'Salicylic Acid' => 'salicylic-acid', 'Glycolic Acid' => 'glycolic-acid', 'Ceramides' => 'ceramides', 'Peptides' => 'peptides', 'Squalane' => 'squalane', 'Centella' => 'centella-asiatica', 'Collagen' => 'collagen', 'Panthenol' => 'panthenol']],
        'gentle-active' => ['label' => 'Key ingredient', 'phrase' => '{a} {type} with {trait}', 'about' => 'The {trait} keeps the formula kind to skin that reacts easily.', 'items' => ['Aloe Vera' => 'aloe-vera', 'Panthenol' => 'panthenol', 'Centella' => 'centella-asiatica', 'Vitamin E' => 'vitamin-e', 'Hyaluronic Acid' => 'hyaluronic-acid', 'Squalane' => 'squalane']],
        'balm-active' => ['label' => 'Key ingredient', 'phrase' => '{a} {type} with {trait}', 'about' => 'The {trait} gives it slip without a greasy feel.', 'items' => ['Shea Butter' => 'shea-butter', 'Vitamin E' => 'vitamin-e', 'Jojoba Oil' => 'jojoba-oil', 'Squalane' => 'squalane', 'Ceramides' => 'ceramides', 'Aloe Vera' => 'aloe-vera']],
        'oil-active' => ['label' => 'Key ingredient', 'phrase' => '{a} {type} with {trait}', 'about' => 'The {trait} absorbs well, so there is little residue.', 'items' => ['Jojoba Oil' => 'jojoba-oil', 'Argan Oil' => 'argan-oil', 'Vitamin E' => 'vitamin-e', 'Squalane' => 'squalane', 'Shea Butter' => 'shea-butter', 'Tea Tree Oil' => 'tea-tree-oil']],
        'growth-active' => ['label' => 'Key ingredient', 'phrase' => '{a} {type} with {trait}', 'about' => 'Use the {trait} formula steadily for a few weeks before judging it.', 'items' => ['Peptides' => 'peptides', 'Panthenol' => 'panthenol', 'Bamboo Extract' => 'bamboo-extract', 'Collagen' => 'collagen', 'Vitamin E' => 'vitamin-e', 'Caffeine' => 'caffeine']],
        'hair-active' => ['label' => 'Key ingredient', 'phrase' => '{a} {type} with {trait}', 'about' => 'The {trait} helps hair feel stronger and look shinier.', 'items' => ['Argan Oil' => 'argan-oil', 'Panthenol' => 'panthenol', 'Jojoba Oil' => 'jojoba-oil', 'Bamboo Extract' => 'bamboo-extract', 'Collagen' => 'collagen', 'Shea Butter' => 'shea-butter', 'Ceramides' => 'ceramides', 'Aloe Vera' => 'aloe-vera']],
        'scalp-active' => ['label' => 'Key ingredient', 'phrase' => '{a} {type} with {trait}', 'about' => 'The {trait} leaves the scalp feeling cool and clean.', 'items' => ['Caffeine' => 'caffeine', 'Salicylic Acid' => 'salicylic-acid', 'Tea Tree Oil' => 'tea-tree-oil', 'Niacinamide' => 'niacinamide', 'Panthenol' => 'panthenol', 'Peptides' => 'peptides']],
    ];

    /**
     * Shades by where the colour goes: name => hex.
     *
     * @var array<string, array<string, string>>
     */
    public const array PALETTES = [
        'lip' => ['Bare Petal' => '#d8a08c', 'Nude Petal' => '#d29680', 'Toffee' => '#b0705a', 'Warm Caramel' => '#b36b4c', 'Rosewood' => '#a35a55', 'Dusty Rose' => '#c26d7d', 'Tea Rose' => '#d98488', 'Peony' => '#d9587e', 'Coral Reef' => '#e8694f', 'Tangerine' => '#e2572f', 'Classic Red' => '#c0182b', 'Ruby Velvet' => '#8f1d2e', 'Brick' => '#8c3327', 'Spiced Cinnamon' => '#9e4a3b', 'Fuchsia' => '#c3216f', 'Mulberry' => '#7d2248', 'Deep Plum' => '#52223c', 'Black Cherry' => '#3f1220', 'Cocoa' => '#5f3527', 'Mauve Mist' => '#a8788a'],
        'eye' => ['Vanilla' => '#efe0c8', 'Champagne' => '#dfc5a6', 'Rose Gold' => '#c98f7c', 'Soft Peach' => '#e6ab8b', 'Terracotta' => '#b3593a', 'Copper' => '#a4562f', 'Bronze' => '#80552f', 'Taupe' => '#93806f', 'Mocha' => '#6a4a3a', 'Espresso' => '#3c2820', 'Olive' => '#6b6a3c', 'Emerald' => '#1f6b4f', 'Teal' => '#1d6470', 'Blue Mist' => '#1e3a5f', 'Lilac' => '#b39bc8', 'Amethyst' => '#6e4a86', 'Plum' => '#552a49', 'Slate' => '#565b63'],
        'liner' => ['Black' => '#0b0b0b', 'Soft Black' => '#232021', 'Espresso' => '#3b251b', 'Chestnut' => '#63402b', 'Navy' => '#17254a', 'Cobalt' => '#1f3f9b', 'Forest' => '#1f4131', 'Plum' => '#4a1f3d', 'Graphite' => '#4b4d52', 'Bronze' => '#7b5430'],
        'lash' => ['Very Black' => '#0a0a0a', 'Soft Black' => '#1f1c1d', 'Brown Black' => '#2b1d18', 'Brown' => '#4b3023', 'Burgundy Haze' => '#4a1525', 'Navy' => '#18264d'],
        'brow' => ['Blonde' => '#b99a6f', 'Taupe' => '#8f7a63', 'Auburn' => '#84492c', 'Soft Brown' => '#76573f', 'Medium Brown' => '#5d4231', 'Ash Brown' => '#5b5048', 'Dark Brown' => '#3f2c22', 'Soft Black' => '#28221f'],
        'complexion' => ['Porcelain' => '#f3dcc8', 'Ivory' => '#efd2b6', 'Shell' => '#eccaae', 'Light Beige' => '#e5bf9c', 'Sand' => '#dbb088', 'Warm Beige' => '#d0a078', 'Honey' => '#c48f61', 'Golden' => '#b98152', 'Caramel' => '#a56d43', 'Amber' => '#925c37', 'Chestnut' => '#7a4a2d', 'Mahogany' => '#613824', 'Espresso' => '#482a1d', 'Ebony' => '#352019'],
        'cheek' => ['Ballet' => '#eab3ac', 'Peach' => '#ee9f80', 'Apricot' => '#e88a62', 'Tea Rose' => '#db8587', 'Rosewood' => '#b86560', 'Watermelon' => '#e35d69', 'Coral' => '#e9705a', 'Berry' => '#a83a5b', 'Mauve' => '#b27a8b', 'Plum' => '#7e3752', 'Terracotta' => '#b85f41', 'Brick' => '#97463a'],
        'bronze' => ['Light' => '#cfa27a', 'Sunlit' => '#c08f62', 'Medium' => '#ad7a50', 'Warm Tan' => '#9c6840', 'Deep Tan' => '#855434', 'Rich' => '#6b412a', 'Cool Contour' => '#8a7060'],
        'glow' => ['Moonstone' => '#e9e2e4', 'Champagne' => '#ecd3b0', 'Pearl' => '#f0e4d8', 'Rose Quartz' => '#ebc0b8', 'Golden Hour' => '#e0b06d', 'Peach Glow' => '#edb894', 'Copper Light' => '#c98658', 'Lilac Frost' => '#d9cbe4'],
        'nail' => ['Milk' => '#f4efe8', 'Ballet Slipper' => '#f0cfca', 'Nude Beige' => '#d9b59c', 'Dusty Rose' => '#c57f86', 'Coral' => '#ec6a55', 'Classic Red' => '#bf1626', 'Cherry' => '#8a1224', 'Burgundy' => '#57142a', 'Hot Pink' => '#dc2f7b', 'Lilac' => '#bda6d3', 'Lavender Grey' => '#a39fb4', 'Sky' => '#93b9da', 'Cobalt' => '#2145a3', 'Navy' => '#1a2547', 'Sage' => '#9caf8f', 'Emerald' => '#12614a', 'Butter' => '#f2dd8d', 'Rust' => '#a94a2a', 'Chocolate' => '#4a2b20', 'Black' => '#101010'],
    ];

    /**
     * Ingredient lists by formula type. {active} becomes the product's own key ingredient.
     *
     * @var array<string, string>
     */
    public const array INCI = [
        'perfume' => 'Alcohol Denat., Parfum / Fragrance, Aqua / Water, Linalool, Limonene, Benzyl Salicylate, Geraniol, Citronellol, Coumarin, Citral.',
        'wax' => 'Ricinus Communis Seed Oil, Candelilla Cera, Copernicia Cerifera Cera, Caprylic/Capric Triglyceride, Silica, {active}Tocopherol. [+/- May Contain: CI 77491, CI 77492, CI 77499, CI 77891, CI 15850].',
        'gloss' => 'Polybutene, Caprylic/Capric Triglyceride, Octyldodecanol, Silica Dimethyl Silylate, {active}Tocopherol, Mica. [+/- May Contain: CI 77891, CI 15850, CI 45410].',
        'balm' => 'Butyrospermum Parkii Butter, Caprylic/Capric Triglyceride, Helianthus Annuus Seed Cera, Prunus Amygdalus Dulcis Oil, {active}Tocopherol, Parfum / Fragrance.',
        'powder' => 'Mica, Talc, Zinc Stearate, Silica, Caprylic/Capric Triglyceride, Dimethicone, {active}Tocopherol. [+/- May Contain: CI 77491, CI 77492, CI 77499, CI 77891, CI 75470].',
        'mascara' => 'Aqua / Water, Copernicia Cerifera Cera, Glyceryl Stearate, Stearic Acid, Acacia Senegal Gum, Butylene Glycol, {active}Panthenol, Phenoxyethanol. [+/- May Contain: CI 77499, CI 77266, CI 77007].',
        'foundation' => 'Aqua / Water, Cyclopentasiloxane, Glycerin, Butylene Glycol, Dimethicone, Magnesium Sulfate, {active}Tocopherol, Phenoxyethanol. [+/- May Contain: CI 77891, CI 77491, CI 77492, CI 77499].',
        'emulsion' => 'Aqua / Water, Glycerin, Caprylic/Capric Triglyceride, Cetearyl Alcohol, Glyceryl Stearate, {active}Tocopherol, Carbomer, Xanthan Gum, Phenoxyethanol, Ethylhexylglycerin.',
        'serum' => 'Aqua / Water, Glycerin, Propanediol, {active}Pentylene Glycol, Xanthan Gum, Sodium PCA, Citric Acid, Phenoxyethanol, Ethylhexylglycerin.',
        'mist' => 'Aqua / Water, Glycerin, Propanediol, {active}Polysorbate 20, Sodium Citrate, Citric Acid, Phenoxyethanol, Parfum / Fragrance.',
        'cleanser' => 'Aqua / Water, Coco-Glucoside, Cocamidopropyl Betaine, Glycerin, Sodium Chloride, {active}Citric Acid, Sodium Benzoate, Potassium Sorbate.',
        'biphase' => 'Aqua / Water, Isododecane, Isopropyl Palmitate, Sodium Chloride, {active}Dipotassium Phosphate, Phenoxyethanol.',
        'oil' => 'Caprylic/Capric Triglyceride, Helianthus Annuus Seed Oil, Prunus Armeniaca Kernel Oil, {active}Tocopherol, Parfum / Fragrance, Linalool.',
        'scrub' => 'Sucrose, Glycerin, Caprylic/Capric Triglyceride, Butyrospermum Parkii Butter, {active}Tocopherol, Parfum / Fragrance.',
        'clay' => 'Aqua / Water, Kaolin, Bentonite, Glycerin, Propanediol, {active}Xanthan Gum, Phenoxyethanol, Ethylhexylglycerin.',
        'sunscreen' => 'Aqua / Water, Dibutyl Adipate, Bis-Ethylhexyloxyphenol Methoxyphenyl Triazine, Diethylamino Hydroxybenzoyl Hexyl Benzoate, Zinc Oxide, Glycerin, {active}Tocopherol, Phenoxyethanol.',
        'shampoo' => 'Aqua / Water, Sodium Coco-Sulfate, Cocamidopropyl Betaine, Glycerin, Sodium Chloride, {active}Polyquaternium-10, Citric Acid, Sodium Benzoate, Parfum / Fragrance.',
        'conditioner' => 'Aqua / Water, Cetearyl Alcohol, Behentrimonium Chloride, Glycerin, {active}Cetyl Esters, Citric Acid, Sodium Benzoate, Parfum / Fragrance.',
        'styling' => 'Aqua / Water, VP/VA Copolymer, Glycerin, Candelilla Cera, Kaolin, {active}Polysorbate 20, Phenoxyethanol, Parfum / Fragrance.',
        'salt' => 'Sodium Chloride, Magnesium Sulfate, Sodium Bicarbonate, {active}Parfum / Fragrance, Linalool, Limonene.',
        'deodorant' => 'Aqua / Water, Sodium Bicarbonate, Glycerin, Zinc Ricinoleate, Maranta Arundinacea Root Powder, {active}Triethyl Citrate, Parfum / Fragrance.',
        'nail' => 'Ethyl Acetate, Butyl Acetate, Nitrocellulose, Acetyl Tributyl Citrate, Isopropyl Alcohol, {active}Silica. [+/- May Contain: CI 77891, CI 15850, CI 77499].',
        'gel-nail' => 'Di-HEMA Trimethylhexyl Dicarbamate, Hydroxypropyl Methacrylate, Trimethylbenzoyl Diphenylphosphine Oxide, Silica. [+/- May Contain: CI 77891, CI 15850, CI 77499].',
        'remover' => 'Ethyl Acetate, Alcohol Denat., Aqua / Water, Glycerin, {active}Parfum / Fragrance.',
        'tool' => 'Not a cosmetic formula: see the material listed under specifications.',
    ];

    /** @return Definition */
    public static function category(string $slug): array
    {
        $category = self::CATEGORIES[$slug] ?? throw new \InvalidArgumentException("No demo products are defined for category [{$slug}].");

        /** @var Definition */
        return [...self::DEFAULTS, ...self::SECTIONS[$category['section']], ...$category];
    }

    /** The photo group for a leaf category, or for a department by its slug. */
    public static function photoGroup(string $slug): string
    {
        return isset(self::CATEGORIES[$slug]) ? self::category($slug)['photos'] : match ($slug) {
            'perfumes' => 'perfume',
            'makeup' => 'makeup',
            'hair' => 'hair',
            'body-care' => 'bath',
            'men' => 'shaving',
            default => 'skincare',
        };
    }
}
