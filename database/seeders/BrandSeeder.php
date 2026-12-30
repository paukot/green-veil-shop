<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * Real beauty houses plus invented ones.
     *
     * "series" maps the catalogue sections a line belongs to (see ProductCatalogue::SECTIONS,
     * separated by spaces) to its names, so no brand sells something it would not make.
     *
     * @var list<array{name: string, country: string, website: ?string, desc: string, class: string, series: array<string, list<string>>}>
     */
    public const CURATED_BRANDS = [
        [
            'name' => 'Maybelline New York',
            'country' => 'US',
            'website' => 'https://www.maybelline.com',
            'desc' => 'Iconic New York color cosmetics brand bringing runway trends to everyday beauty routines.',
            'class' => 'drugstore',
            'series' => ['eyes' => ['Lash Sensational', 'Colossal', 'Master'], 'lips' => ['SuperStay', 'Lifter'], 'face' => ['Fit Me', 'Dream'], 'brows' => ['Tattoo Studio']],
        ],
        [
            'name' => 'L\'Oréal Paris',
            'country' => 'FR',
            'website' => 'https://www.lorealparisusa.com',
            'desc' => 'World-leading beauty house pioneering scientific innovation and accessible luxury.',
            'class' => 'drugstore',
            'series' => ['eyes' => ['Telescopic'], 'lips' => ['Color Riche'], 'face' => ['True Match'], 'eyes face' => ['Infaillible'], 'hair' => ['Elvive'], 'skincare' => ['Revitalift', 'Age Perfect']],
        ],
        [
            'name' => 'CeraVe',
            'country' => 'US',
            'website' => 'https://www.cerave.com',
            'desc' => 'Dermatologist-developed skincare formulated with 3 essential ceramides to restore the skin barrier.',
            'class' => 'dermocosmetic',
            'series' => ['skincare removal' => ['Daily Care', 'Blemish Control'], 'body' => ['Barrier Repair', 'SA Smoothing']],
        ],
        [
            'name' => 'La Roche-Posay',
            'country' => 'FR',
            'website' => 'https://www.laroche-posay.com',
            'desc' => 'Thermal spring water dermocosmetics recommended by 90,000+ dermatologists worldwide.',
            'class' => 'dermocosmetic',
            'series' => ['skincare removal' => ['Effaclar', 'Toleriane'], 'skincare' => ['Hyalu B5', 'Cicaplast'], 'body' => ['Lipikar']],
        ],
        [
            'name' => 'The Ordinary',
            'country' => 'CA',
            'website' => 'https://theordinary.com',
            'desc' => 'Clinical formulations with integrity, offering targeted active ingredients at transparent prices.',
            'class' => 'dermocosmetic',
            'series' => ['skincare' => ['Direct Acids', 'Daily Set', 'More Molecules'], 'hair' => ['Hair Density']],
        ],
        [
            'name' => 'Green Veil Organics',
            'country' => 'PL',
            'website' => 'https://greenveil.shop',
            'desc' => 'Clean skincare handcrafted in Poland with certified organic ingredients.',
            'class' => 'natural_organic',
            'series' => ['lips face' => ['Satin Bloom', 'Pure Petal'], 'skincare removal body hair' => ['Barrier Therapy', 'Radiance Boost', 'Nordic Pine']],
        ],
        [
            'name' => 'COSRX',
            'country' => 'KR',
            'website' => 'https://www.cosrx.com',
            'desc' => 'Korean skincare leader renowned for gentle BHA, AHA, and snail mucin barrier treatments.',
            'class' => 'k_beauty',
            'series' => ['skincare removal' => ['Advanced Snail', 'Low pH', 'Propolis Light']],
        ],
        [
            'name' => 'Rituals',
            'country' => 'NL',
            'website' => 'https://www.rituals.com',
            'desc' => 'Luxurious body care and home fragrance inspired by ancient Eastern wellness traditions.',
            'class' => 'luxury',
            'series' => ['perfumes body' => ['The Ritual of Sakura', 'The Ritual of Karma', 'The Ritual of Mehr'], 'men' => ['Homme']],
        ],
        [
            'name' => 'Bioderma',
            'country' => 'FR',
            'website' => 'https://www.bioderma.com',
            'desc' => 'Biomimetic dermatological skincare and inventors of Sensibio H2O micellar technology.',
            'class' => 'dermocosmetic',
            'series' => ['removal skincare' => ['Sensibio', 'Sebium', 'Hydrabio'], 'body' => ['Atoderm']],
        ],
        [
            'name' => 'Kiehl\'s',
            'country' => 'US',
            'website' => 'https://www.kiehls.com',
            'desc' => 'Historic New York heritage crafting efficacious skincare formulas since 1851.',
            'class' => 'luxury',
            'series' => ['skincare' => ['Ultra Facial', 'Midnight Recovery', 'Calendula'], 'body' => ['Creme de Corps'], 'men' => ['Facial Fuel']],
        ],
        [
            'name' => 'NYX Professional Makeup',
            'country' => 'US',
            'website' => 'https://www.nyxcosmetics.com',
            'desc' => 'Pro-level pigments, inclusive shade ranges, and cruelty-free makeup essentials.',
            'class' => 'professional',
            'series' => ['lips' => ['Butter', 'Fat Oil'], 'eyes' => ['Epic Ink', 'Ultimate'], 'face' => ['Bare With Me'], 'brows' => ['Lift & Snatch']],
        ],
        [
            'name' => 'Vichy Laboratories',
            'country' => 'FR',
            'website' => 'https://www.vichyusa.com',
            'desc' => 'Volcanic mineralizing water skincare formulated to strengthen and defend the skin barrier.',
            'class' => 'dermocosmetic',
            'series' => ['skincare' => ['Liftactiv', 'Mineral 89', 'Normaderm'], 'hair' => ['Dercos'], 'men' => ['Homme']],
        ],

        // Invented for the demo, to give the range more variety than the real houses alone.
        [
            'name' => 'Maison Orvelle',
            'country' => 'FR',
            'website' => null,
            'desc' => 'Paris perfume house that works in small batches.',
            'class' => 'luxury',
            'series' => ['perfumes body lips' => ['Rue Calme', 'Nuit Claire', 'Jardin Secret', 'No. 12']],
        ],
        [
            'name' => 'Aurelien Voss',
            'country' => 'DE',
            'website' => null,
            'desc' => 'Berlin studio for dry, modern scents and simple grooming.',
            'class' => 'luxury',
            'series' => ['perfumes men' => ['Studio', 'Graphit', 'Nordwind', 'Atelier']],
        ],
        [
            'name' => 'Casa Lumbra',
            'country' => 'ES',
            'website' => null,
            'desc' => 'Mediterranean scents for skin, bath and home.',
            'class' => 'luxury',
            'series' => ['perfumes body' => ['Azahar', 'Siesta', 'Costa', 'Patio']],
        ],
        [
            'name' => 'Nocturne & Fig',
            'country' => 'GB',
            'website' => null,
            'desc' => 'Evening scents and rich body care from London.',
            'class' => 'luxury',
            'series' => ['perfumes body' => ['After Dark', 'Velvet Hour', 'Orchard', 'Library']],
        ],
        [
            'name' => 'Tansy & Thorn',
            'country' => 'IE',
            'website' => null,
            'desc' => 'Hedgerow botanicals blended on the Irish west coast.',
            'class' => 'natural_organic',
            'series' => ['perfumes body skincare' => ['Hedgerow', 'Wild Atlantic', 'Bog Myrtle', 'Meadow']],
        ],
        [
            'name' => 'Rosalva',
            'country' => 'PT',
            'website' => null,
            'desc' => 'Family soap and scent maker from Porto.',
            'class' => 'natural_organic',
            'series' => ['perfumes body lips' => ['Azulejo', 'Ribeira', 'Dona Rosa', 'Saudade']],
        ],
        [
            'name' => 'Onyx & Reed',
            'country' => 'NL',
            'website' => null,
            'desc' => 'Pared-back scents and grooming from Amsterdam.',
            'class' => 'luxury',
            'series' => ['perfumes men body' => ['Canal', 'Ink', 'Linen', 'Night Ferry']],
        ],
        [
            'name' => 'Vesper Row',
            'country' => 'FR',
            'website' => null,
            'desc' => 'Scent and eye colour made for late evenings.',
            'class' => 'luxury',
            'series' => ['perfumes eyes lips' => ['Vesper', 'Boulevard', 'Encore', 'Premiere']],
        ],
        [
            'name' => 'Isola Nera',
            'country' => 'IT',
            'website' => null,
            'desc' => 'Volcanic-island scents with a mineral edge.',
            'class' => 'luxury',
            'series' => ['perfumes men' => ['Basalto', 'Scirocco', 'Notte', 'Salina']],
        ],
        [
            'name' => 'Petalune',
            'country' => 'FR',
            'website' => null,
            'desc' => 'Soft colour with a high share of plant ingredients.',
            'class' => 'natural_organic',
            'series' => ['lips face eyes' => ['Aube', 'Pétale', 'Clair', 'Lune']],
        ],
        [
            'name' => 'Sorbetta',
            'country' => 'IT',
            'website' => null,
            'desc' => 'Bright, playful colour from Milan.',
            'class' => 'drugstore',
            'series' => ['lips nails face' => ['Gelato', 'Pop', 'Dolce', 'Festa']],
        ],
        [
            'name' => 'Velour Theory',
            'country' => 'US',
            'website' => null,
            'desc' => 'Long-wear textures tested on film sets.',
            'class' => 'professional',
            'series' => ['lips face eyes tools' => ['No. 01', 'Backstage', 'Proof', 'Method']],
        ],
        [
            'name' => 'Obelle Pro',
            'country' => 'US',
            'website' => null,
            'desc' => 'Make-up artist staples in a wide shade range.',
            'class' => 'professional',
            'series' => ['eyes face brows tools lips' => ['Edit', 'Studio Kit', 'Artist', 'Core']],
        ],
        [
            'name' => 'Kobalt Lab',
            'country' => 'DE',
            'website' => null,
            'desc' => 'High-pigment colour from a small Berlin lab.',
            'class' => 'professional',
            'series' => ['eyes brows nails' => ['Pigment', 'Volt', 'Spectrum', 'Prisma']],
        ],
        [
            'name' => 'Lumiq',
            'country' => 'PL',
            'website' => null,
            'desc' => 'Everyday colour made near Kraków at fair prices.',
            'class' => 'drugstore',
            'series' => ['eyes lips face nails brows tools' => ['Everyday', 'Aura', 'Move', 'Essential']],
        ],
        [
            'name' => 'Browsmith',
            'country' => 'GB',
            'website' => null,
            'desc' => 'One thing done well: brows and lashes.',
            'class' => 'professional',
            'series' => ['brows eyes' => ['Blueprint', 'Arch', 'Workshop', 'Fineline']],
        ],
        [
            'name' => 'Lacca Viva',
            'country' => 'IT',
            'website' => null,
            'desc' => 'Salon nail colour with an Italian finish.',
            'class' => 'professional',
            'series' => ['nails' => ['Classica', 'Riviera', 'Corso', 'Smalto']],
        ],
        [
            'name' => 'Polaris Nails',
            'country' => 'PL',
            'website' => null,
            'desc' => 'Gel systems and nail care for home and salon.',
            'class' => 'professional',
            'series' => ['nails' => ['Orbit', 'Aurora', 'North', 'Salon']],
        ],
        [
            'name' => 'Brushwork Atelier',
            'country' => 'PL',
            'website' => null,
            'desc' => 'Hand-finished make-up tools.',
            'class' => 'professional',
            'series' => ['tools' => ['Atelier', 'Signature', 'Everyday', 'Travel']],
        ],
        [
            'name' => 'Halcyra',
            'country' => 'SE',
            'website' => null,
            'desc' => 'Short formulas for skin that reacts to everything.',
            'class' => 'dermocosmetic',
            'series' => ['skincare removal' => ['Calm', 'Still', 'Clear', 'Bare']],
        ],
        [
            'name' => 'Solenne Derm',
            'country' => 'CH',
            'website' => null,
            'desc' => 'Swiss pharmacy care for dry and mature skin.',
            'class' => 'dermocosmetic',
            'series' => ['skincare removal body' => ['Alpine', 'Intensive', 'Balance', 'Comfort']],
        ],
        [
            'name' => 'Miru Hana',
            'country' => 'JP',
            'website' => null,
            'desc' => 'Layered hydration and gentle cleansing from Kyoto.',
            'class' => 'k_beauty',
            'series' => ['skincare removal lips' => ['Rice Bloom', 'Morning Dew', 'Camellia', 'Yuzu']],
        ],
        [
            'name' => 'Dallae Skin',
            'country' => 'KR',
            'website' => null,
            'desc' => 'Seoul skincare built around fermented ingredients.',
            'class' => 'k_beauty',
            'series' => ['skincare removal face' => ['Dew Lab', 'First Step', 'Mugwort', 'Glow No. 3']],
        ],
        [
            'name' => 'Pipette Works',
            'country' => 'CA',
            'website' => null,
            'desc' => 'Single-minded actives in plain bottles.',
            'class' => 'dermocosmetic',
            'series' => ['skincare hair' => ['Formula A', 'Formula B', 'Fundamentals', 'Boost']],
        ],
        [
            'name' => 'Fjordlys',
            'country' => 'NO',
            'website' => null,
            'desc' => 'Cold-climate care with Nordic berries and birch.',
            'class' => 'natural_organic',
            'series' => ['skincare body hair men' => ['Birch', 'Cloudberry', 'Midnight Sun', 'Fjell']],
        ],
        [
            'name' => 'Saltmere',
            'country' => 'AU',
            'website' => null,
            'desc' => 'Coastal care made with seaweed and mineral salts.',
            'class' => 'natural_organic',
            'series' => ['body hair skincare' => ['Tidal', 'Reef', 'Driftwood', 'Low Tide']],
        ],
        [
            'name' => 'Verdant Row',
            'country' => 'GB',
            'website' => null,
            'desc' => 'Allotment-inspired hair and body care.',
            'class' => 'natural_organic',
            'series' => ['hair body' => ['Allotment', 'Greenhouse', 'Kitchen Garden', 'Hothouse']],
        ],
        [
            'name' => 'Kelda Hair Lab',
            'country' => 'FI',
            'website' => null,
            'desc' => 'Salon hair care for hard water and long winters.',
            'class' => 'professional',
            'series' => ['hair' => ['Restore', 'Polar', 'Silk Line', 'Root']],
        ],
        [
            'name' => 'Argantine',
            'country' => 'FR',
            'website' => null,
            'desc' => 'Rich oils and masks for dry, textured hair.',
            'class' => 'luxury',
            'series' => ['hair body' => ['Or Liquide', 'Souk', 'Rituel', 'Nomade']],
        ],
        [
            'name' => 'Tresse',
            'country' => 'FR',
            'website' => null,
            'desc' => 'Simple, good-smelling hair care for every day.',
            'class' => 'drugstore',
            'series' => ['hair' => ['Quotidien', 'Volume Air', 'Boucles', 'Douceur']],
        ],
        [
            'name' => 'Marlowe Barber Co.',
            'country' => 'GB',
            'website' => null,
            'desc' => 'Shop-tested shaving and styling from Leeds.',
            'class' => 'professional',
            'series' => ['men hair' => ['Shop Floor', 'Straight Edge', 'Regular', 'Sunday']],
        ],
        [
            'name' => 'Stormgard',
            'country' => 'DK',
            'website' => null,
            'desc' => 'Weatherproof care for skin and beards.',
            'class' => 'natural_organic',
            'series' => ['men' => ['North Sea', 'Harbour', 'Gale', 'Anchor']],
        ],
        [
            'name' => 'Cortina Barba',
            'country' => 'IT',
            'website' => null,
            'desc' => 'Traditional Italian barbering, updated.',
            'class' => 'luxury',
            'series' => ['men' => ['Classico', 'Barbiere', 'Dolomiti', 'Sera']],
        ],
    ];

    public function run(): void
    {
        $now = Carbon::now();
        $seedImages = SeedImages::make();

        foreach (self::CURATED_BRANDS as $index => $brandData) {
            DB::table('brands')->updateOrInsert(
                ['slug' => Str::slug($brandData['name'])],
                [
                    'name' => $brandData['name'],
                    'country_of_origin' => $brandData['country'],
                    'website_url' => $brandData['website'],
                    'description' => $brandData['desc'],
                    'logo_path' => $seedImages->brandLogo($brandData['name']),
                    'is_active' => true,
                    'sort_order' => $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
