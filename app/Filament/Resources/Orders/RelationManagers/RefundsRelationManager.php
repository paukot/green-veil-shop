<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\Refund;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RefundsRelationManager extends RelationManager
{
    protected static string $relationship = 'refunds';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('adminUser'))
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No refunds')
            ->columns([
                TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->money(config('shop.currency'), divideBy: 100)
                    ->weight('bold'),
                TextColumn::make('reason')
                    ->state(fn (Refund $record): string => $record->reasonLabel()),
                IconColumn::make('restocked')
                    ->boolean(),
                TextColumn::make('adminUser.name')
                    ->label('Issued by')
                    ->placeholder('Stripe dashboard'),
                TextColumn::make('provider_refund_id')
                    ->label('Provider reference')
                    ->placeholder('—')
                    ->copyable(),
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('M j, Y H:i:s'),
            ]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
