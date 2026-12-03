<?php

declare(strict_types=1);

use App\Filament\Resources\DeliveryOptions\Pages\CreateDeliveryOption;
use App\Filament\Resources\DeliveryOptions\Pages\EditDeliveryOption;
use App\Filament\Resources\DeliveryOptions\Pages\ListDeliveryOptions;
use App\Models\DeliveryOption;
use Livewire\Livewire;

beforeEach(function () {
    actingAsAdmin();
});

/**
 * @return array<string, mixed>
 */
function deliveryOptionFormData(array $overrides = []): array
{
    return [
        'name' => 'Express courier',
        'code' => 'express',
        'price_cents' => '9.95',
        'free_threshold_cents' => '100',
        'estimated_days_min' => 1,
        'estimated_days_max' => 2,
        'is_active' => true,
        ...$overrides,
    ];
}

it('lists delivery options', function () {
    $options = DeliveryOption::factory()->count(2)->create();

    Livewire::test(ListDeliveryOptions::class)->assertCanSeeTableRecords($options);
});

it('stores prices entered in euros as cents', function () {
    Livewire::test(CreateDeliveryOption::class)
        ->fillForm(deliveryOptionFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DeliveryOption::query()->sole())
        ->price_cents->toBe(995)
        ->free_threshold_cents->toBe(10000);
});

it('refuses a code another delivery option uses', function () {
    DeliveryOption::factory()->create(['code' => 'express']);

    Livewire::test(CreateDeliveryOption::class)
        ->fillForm(deliveryOptionFormData())
        ->call('create')
        ->assertHasFormErrors(['code']);
});

it('refuses a delivery window whose latest day comes before its earliest', function () {
    $option = DeliveryOption::factory()->create();

    Livewire::test(EditDeliveryOption::class, ['record' => $option->id])
        ->fillForm(['estimated_days_min' => 5, 'estimated_days_max' => 3])
        ->call('save')
        ->assertHasFormErrors(['estimated_days_max']);
});
