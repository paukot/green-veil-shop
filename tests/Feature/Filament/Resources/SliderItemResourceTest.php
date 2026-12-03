<?php

declare(strict_types=1);

use App\Filament\Resources\SliderItems\Pages\EditSliderItem;
use App\Filament\Resources\SliderItems\Pages\ListSliderItems;
use App\Models\SliderItem;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    actingAsAdmin();
    Storage::fake('public');
});

/**
 * A slide whose image exists on disk, as the edit form's upload field expects.
 */
function slideWithImage(array $attributes = []): SliderItem
{
    $slide = SliderItem::factory()->create($attributes);
    Storage::disk('public')->put($slide->image, 'image');

    return $slide;
}

it('lists slides, including scheduled and hidden ones', function () {
    $slides = [
        SliderItem::factory()->create(),
        SliderItem::factory()->hidden()->create(),
        SliderItem::factory()->expired()->create(),
        SliderItem::factory()->upcoming()->create(),
    ];

    Livewire::test(ListSliderItems::class)->assertCanSeeTableRecords($slides);
});

it('reschedules a slide', function () {
    $slide = slideWithImage();

    Livewire::test(EditSliderItem::class, ['record' => $slide->id])
        ->fillForm(['starts_at' => '2026-12-20 00:00:00', 'ends_at' => '2027-01-06 23:59:00'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($slide->fresh()->ends_at->toDateString())->toBe('2027-01-06');
});

it('refuses a slide that stops showing before it starts', function () {
    $slide = slideWithImage();

    Livewire::test(EditSliderItem::class, ['record' => $slide->id])
        ->fillForm(['starts_at' => '2026-12-20 00:00:00', 'ends_at' => '2026-12-01 00:00:00'])
        ->call('save')
        ->assertHasFormErrors(['ends_at']);
});

it('links a slide to a page of the shop or a full web address, nothing else', function (string $url, bool $accepted) {
    $slide = slideWithImage();

    $test = Livewire::test(EditSliderItem::class, ['record' => $slide->id])
        ->fillForm(['url' => $url])
        ->call('save');

    $accepted ? $test->assertHasNoFormErrors() : $test->assertHasFormErrors(['url']);
})->with([
    'shop path' => ['/categories/perfumes', true],
    'outside page' => ['https://example.com/spring', true],
    'protocol-relative host' => ['//evil.example', false],
    'script' => ['javascript:alert(1)', false],
    'bare word' => ['products', false],
]);
