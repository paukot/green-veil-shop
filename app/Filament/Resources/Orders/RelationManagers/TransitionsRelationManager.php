<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\OrderStatusTransition;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The order's audit trail: every status change, who made it and why. Read-only by design.
 */
class TransitionsRelationManager extends RelationManager
{
    protected static string $relationship = 'transitions';

    protected static ?string $title = 'History';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('actor'))
            ->defaultSort('id', 'desc')
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('M j, Y H:i:s'),
                TextColumn::make('headline')
                    ->label('Event')
                    ->state(fn (OrderStatusTransition $record): string => $record->headline())
                    ->weight('bold'),
                TextColumn::make('to_status')
                    ->label('Order')
                    ->badge()
                    ->color(fn (OrderStatus $state): string => $state->color())
                    ->description(fn (OrderStatusTransition $record): ?string => $record->statusChanged() ? 'from '.$record->from_status?->label() : null),
                TextColumn::make('to_payment_status')
                    ->label('Payment')
                    ->badge()
                    ->color(fn (PaymentStatus $state): string => $state->color())
                    ->description(fn (OrderStatusTransition $record): ?string => $record->paymentStatusChanged() ? 'from '.$record->from_payment_status?->label() : null),
                TextColumn::make('actor')
                    ->label('By')
                    ->state(fn (OrderStatusTransition $record): string => $record->actorLabel()),
                TextColumn::make('note')
                    ->placeholder('—')
                    ->wrap(),
            ]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
