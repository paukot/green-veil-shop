<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryOptions\Schemas;

use App\Filament\Forms\MoneyInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class DeliveryOptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Details')
                    ->columnSpan(1)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                        TextInput::make('name')
                            ->required(),
                        Textarea::make('description')
                            ->rows(2),
                    ]),

                Section::make('Settings')
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->helperText('Unique identifier, e.g. standard, express, pickup'),
                        MoneyInput::make('price_cents')
                            ->label('Price')
                            ->required(),
                        MoneyInput::make('free_threshold_cents')
                            ->label('Free Shipping Threshold')
                            ->nullable()
                            ->helperText('Free shipping on orders above this amount'),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('estimated_days_min')
                                    ->label('Min Days')
                                    ->numeric()
                                    ->integer()
                                    ->nullable(),
                                TextInput::make('estimated_days_max')
                                    ->label('Max Days')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(fn (Get $get): mixed => $get('estimated_days_min'))
                                    ->nullable(),
                            ]),
                        TextInput::make('sort_order')
                            ->label('Sort Order')
                            ->numeric()
                            ->integer()
                            ->default(0),
                    ]),
            ]);
    }
}
