<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\Refund;
use App\Services\Documents\OrderDocuments;
use Filament\Actions\Action;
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
                TextColumn::make('credit_note_number')
                    ->label('Credit note')
                    ->placeholder('—'),
                TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->money(config('shop.currency'), divideBy: 100)
                    ->weight('bold'),
                TextColumn::make('tax_cents')
                    ->label('VAT')
                    ->money(config('shop.currency'), divideBy: 100),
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
            ])
            ->recordActions([
                Action::make('downloadCreditNote')
                    ->label('Credit note PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->visible(fn (Refund $record): bool => $record->credit_note_number !== null)
                    ->action(fn (Refund $record, OrderDocuments $documents) => $documents->downloadCreditNote($record)),
            ]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
