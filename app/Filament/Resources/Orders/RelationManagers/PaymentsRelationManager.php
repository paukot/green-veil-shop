<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Payments\Stripe\StripeGateway;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payment Attempts & Records';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        $stripeBase = StripeGateway::dashboardUrl();

        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('driver')
                    ->label('Gateway')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('amount_cents')
                    ->label('Amount')
                    ->money(config('shop.currency'), divideBy: 100)
                    ->weight('bold'),
                TextColumn::make('stripe_payment_intent_id')
                    ->label('Payment Intent')
                    ->placeholder('—')
                    ->copyable()
                    ->url(fn (?string $state): ?string => $state ? "{$stripeBase}payments/{$state}" : null, shouldOpenInNewTab: true),
                TextColumn::make('failure_reason')
                    ->label('Failure Reason')
                    ->placeholder('—')
                    ->color('danger')
                    ->wrap(),
                TextColumn::make('paid_at')
                    ->label('Paid At')
                    ->dateTime('M j, Y H:i:s')
                    ->placeholder('Unpaid'),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M j, Y H:i:s')
                    ->sortable(),
            ]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
