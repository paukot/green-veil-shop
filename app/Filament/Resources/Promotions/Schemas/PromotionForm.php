<?php

declare(strict_types=1);

namespace App\Filament\Resources\Promotions\Schemas;

use App\Enums\DiscountType;
use App\Filament\Forms\MoneyInput;
use App\Models\Promotion;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PromotionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(1)
                    ->schema([
                        Section::make('Promotion Details')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('code')
                                            ->label('Coupon Code')
                                            ->nullable()
                                            ->maxLength(255)
                                            ->rule(fn (?Promotion $record): Closure => self::codeIsFree($record))
                                            ->helperText('Leave empty for automatic/cart-wide promotions')
                                            ->columnSpanFull(),
                                        Select::make('discount_type')
                                            ->label('Discount Type')
                                            ->options(DiscountType::class)
                                            ->required()
                                            ->live(),
                                        // Stored in hundredths either way (basis points or cents),
                                        // so the form shows and accepts "15.00" for both.
                                        TextInput::make('discount_value')
                                            ->label('Discount Value')
                                            ->numeric()
                                            ->required()
                                            ->step(0.01)
                                            ->suffix(fn (Get $get) => self::isPercentage($get('discount_type')) ? '%' : MoneyInput::currencySymbol())
                                            ->minValue(0.01)
                                            ->maxValue(fn (Get $get): ?int => self::isPercentage($get('discount_type')) ? 100 : null)
                                            ->formatStateUsing(fn (mixed $state): ?string => is_numeric($state) ? number_format((int) $state / 100, 2, '.', '') : null)
                                            ->dehydrateStateUsing(fn (mixed $state): ?int => is_numeric($state) ? (int) round((float) $state * 100) : null),
                                        MoneyInput::make('minimum_order_cents')
                                            ->label('Minimum Order Amount')
                                            ->nullable(),
                                        TextInput::make('usage_limit')
                                            ->label('Usage Limit')
                                            ->numeric()
                                            ->integer()
                                            ->nullable()
                                            ->helperText('Max total uses (empty = unlimited)'),
                                        TextInput::make('usage_limit_per_user')
                                            ->label('Limit Per User')
                                            ->numeric()
                                            ->integer()
                                            ->nullable(),
                                    ]),
                            ]),

                        Section::make('Description')
                            ->schema([
                                TextInput::make('name')
                                    ->required(),
                                Textarea::make('description')
                                    ->rows(2),
                            ]),
                    ]),

                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Status & Schedule')
                            ->schema([
                                Toggle::make('is_active')
                                    ->label('Active')
                                    ->default(true),
                                DateTimePicker::make('starts_at')
                                    ->label('Starts At')
                                    ->nullable()
                                    ->helperText('Leave empty to start immediately'),
                                DateTimePicker::make('ends_at')
                                    ->label('Ends At')
                                    ->nullable()
                                    ->minDate(fn (Get $get): mixed => $get('starts_at'))
                                    ->helperText('Leave empty for no expiry'),
                            ]),
                        Section::make('Product Targeting')
                            ->schema([
                                Toggle::make('applies_to_all_products')
                                    ->label('Applies to All Products')
                                    ->default(true)
                                    ->live(),
                                Select::make('products')
                                    ->label('Specific Products')
                                    ->multiple()
                                    ->relationship('products', 'slug')
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn (Get $get) => ! $get('applies_to_all_products')),
                            ]),
                    ]),
            ]);
    }

    /**
     * Codes are stored upper-cased and trimmed, so "spring10" collides with "SPRING10". The
     * database index also counts soft-deleted promotions, which a restore would bring back.
     *
     * @return Closure(string, mixed, Closure): void
     */
    private static function codeIsFree(?Promotion $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            $isTaken = Promotion::withTrashed()
                ->where('code', Promotion::normalizeCode($value))
                ->when($record, fn (Builder $query) => $query->whereKeyNot($record?->getKey()))
                ->exists();

            if ($isTaken) {
                $fail('Another promotion already uses this code.');
            }
        };
    }

    private static function isPercentage(mixed $discountType): bool
    {
        return ($discountType instanceof DiscountType ? $discountType : DiscountType::tryFrom((string) $discountType)) === DiscountType::Percentage;
    }
}
