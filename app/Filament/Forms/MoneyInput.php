<?php

declare(strict_types=1);

namespace App\Filament\Forms;

use App\Support\Money;
use Filament\Forms\Components\TextInput;

/**
 * A price field that shows major units ("12.50") and stores integer cents.
 *
 * Bind it to the `*_cents` column: `MoneyInput::make('price_cents')`.
 */
class MoneyInput
{
    public static function make(string $centsColumn): TextInput
    {
        return TextInput::make($centsColumn)
            ->numeric()
            ->minValue(0)
            ->step(0.01)
            ->inputMode('decimal')
            ->prefix(fn (): string => self::currencySymbol())
            ->formatStateUsing(fn (mixed $state): ?string => is_numeric($state) ? Money::ofCents((int) $state)->toDecimal() : null)
            ->dehydrateStateUsing(fn (mixed $state): ?int => is_numeric($state) ? Money::fromDecimal($state)->cents : null);
    }

    public static function currencySymbol(): string
    {
        return trim(str_replace(['0', '.', ',', "\u{00A0}"], '', Money::zero()->format()));
    }
}
