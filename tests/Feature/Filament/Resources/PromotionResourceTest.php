<?php

declare(strict_types=1);

use App\Enums\DiscountType;
use App\Filament\Resources\Promotions\Pages\CreatePromotion;
use App\Filament\Resources\Promotions\Pages\EditPromotion;
use App\Filament\Resources\Promotions\Pages\ListPromotions;
use App\Models\Promotion;
use Livewire\Livewire;

beforeEach(function () {
    actingAsAdmin();
});

/**
 * @return array<string, mixed>
 */
function promotionFormData(array $overrides = []): array
{
    return [
        'name' => 'Spring Ritual',
        'code' => 'spring15',
        'discount_type' => DiscountType::Percentage,
        'discount_value' => '15',
        'is_active' => true,
        'applies_to_all_products' => true,
        ...$overrides,
    ];
}

it('lists promotions', function () {
    $promotions = Promotion::factory()->count(2)->create();

    Livewire::test(ListPromotions::class)->assertCanSeeTableRecords($promotions);
});

it('stores the discount in hundredths and the code upper-cased', function (DiscountType $type, string $entered, int $stored) {
    Livewire::test(CreatePromotion::class)
        ->fillForm(promotionFormData(['discount_type' => $type, 'discount_value' => $entered]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Promotion::query()->sole())
        ->code->toBe('SPRING15')
        ->discount_value->toBe($stored);
})->with([
    '15 % is 1500 basis points' => [DiscountType::Percentage, '15', 1500],
    '€5.50 off is 550 cents' => [DiscountType::FixedAmount, '5.50', 550],
]);

it('refuses a percentage above 100', function () {
    Livewire::test(CreatePromotion::class)
        ->fillForm(promotionFormData(['discount_value' => '150']))
        ->call('create')
        ->assertHasFormErrors(['discount_value']);
});

it('refuses a code another promotion already uses, whatever its case or whether it was deleted', function (bool $otherIsDeleted) {
    $other = Promotion::factory()->create(['code' => 'SPRING15']);
    if ($otherIsDeleted) {
        $other->delete();
    }

    Livewire::test(CreatePromotion::class)
        ->fillForm(promotionFormData(['code' => ' spring15 ']))
        ->call('create')
        ->assertHasFormErrors(['code']);

    expect(Promotion::withTrashed()->count())->toBe(1);
})->with(['live promotion' => false, 'deleted promotion' => true]);

it('lets a promotion keep its own code when edited', function () {
    $promotion = Promotion::factory()->create(['code' => 'SPRING15']);

    Livewire::test(EditPromotion::class, ['record' => $promotion->id])
        ->fillForm(['name' => 'Spring Ritual, extended'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($promotion->fresh()->name)->toBe('Spring Ritual, extended');
});

it('refuses a promotion that ends before it starts', function () {
    Livewire::test(CreatePromotion::class)
        ->fillForm(promotionFormData(['starts_at' => '2026-12-10 09:00:00', 'ends_at' => '2026-12-01 09:00:00']))
        ->call('create')
        ->assertHasFormErrors(['ends_at']);
});
