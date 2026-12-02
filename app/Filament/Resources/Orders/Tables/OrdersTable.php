<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Actions\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Row actions ask each order for its payment driver.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('paymentOption'))
            ->columns([
                TextColumn::make('number')
                    ->label('Order #')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(),
                TextColumn::make('customer_email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge(),
                TextColumn::make('total_cents')
                    ->label('Total')
                    ->money(config('shop.currency'), divideBy: 100)
                    ->sortable(),
                TextColumn::make('deliveryOption.code')
                    ->label('Delivery')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(OrderStatus::class),
                SelectFilter::make('payment_status')
                    ->options(PaymentStatus::class),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Manage'),
                // Read-only roles (the demo admin) open the order's view page instead.
                ViewAction::make()
                    ->hidden(fn (Order $record): bool => OrderResource::canEdit($record)),
                ActionGroup::make([
                    OrderActions::confirmOfflinePayment(),
                    OrderActions::markShipped(),
                    OrderActions::markDelivered(),
                    OrderActions::refund(),
                    OrderActions::cancel(),
                    OrderActions::viewInStripe(),
                ]),
            ]);
    }
}
