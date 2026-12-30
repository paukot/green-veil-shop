<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SliderItem;
use Database\Seeders\Support\SeedImages;
use Illuminate\Database\Seeder;

class SliderItemSeeder extends Seeder
{
    public function run(): void
    {
        $seedImages = SeedImages::make();

        $slides = [
            [
                'title' => 'Skincare that works, simply made',
                'subtitle' => 'Cleansers, serums and creams for morning and night.',
                'image' => $seedImages->slideImage('skincare'),
                'url' => '/products',
                'sort_order' => 0,
                'is_active' => true,
                'alt_text' => 'Green Veil skincare collection',
                'button_label' => 'Shop collection',
            ],
            [
                'title' => 'A slower approach to beauty',
                'subtitle' => 'Take your time. Start with one product and see how your skin responds.',
                'image' => $seedImages->slideImage('favourites'),
                'url' => '/products',
                'sort_order' => 1,
                'is_active' => true,
                'alt_text' => 'Green Veil featured products',
                'button_label' => 'Explore favourites',
            ],
            [
                'title' => 'Signature Fragrances & Scents',
                'subtitle' => 'Perfumes from fresh and floral to warm and deep.',
                'image' => $seedImages->slideImage('perfumes'),
                'url' => '/categories/perfumes',
                'sort_order' => 2,
                'is_active' => true,
                'alt_text' => 'Green Veil luxury fragrances',
                'button_label' => 'Shop perfumes',
            ],
            [
                'title' => 'Luminous Clean Makeup',
                'subtitle' => 'Lightweight colour for face, eyes and lips.',
                'image' => $seedImages->slideImage('makeup'),
                'url' => '/categories/makeup',
                'sort_order' => 3,
                'is_active' => true,
                'alt_text' => 'Green Veil clean cosmetics',
                'button_label' => 'View makeup',
            ],
        ];

        // Drop slides left over from older seeds that pointed at missing files or dead external links.
        SliderItem::query()
            ->where(fn ($query) => $query->where('image', 'like', 'sliders/%')->orWhere('image', 'like', 'http%'))
            ->delete();

        foreach ($slides as $slide) {
            if ($slide['image'] === null) {
                $this->command?->warn("Skipped slide '{$slide['title']}': its image was not downloaded (run app:fetch-seed-images).");

                continue;
            }

            SliderItem::updateOrCreate(['title' => $slide['title']], $slide);
        }
    }
}
