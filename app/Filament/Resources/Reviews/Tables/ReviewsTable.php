<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Reviews\Actions\ReviewActions;
use App\Models\Review;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['product:id,name,slug', 'user:id,name,email']))
            ->columns([
                TextColumn::make('rating')
                    ->label('Rating')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', Review::MAX_RATING - $state))
                    ->color(fn (int $state): string => $state >= 4 ? 'success' : ($state === 3 ? 'warning' : 'danger'))
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Review')
                    ->placeholder('No title')
                    ->weight('medium')
                    ->description(fn (Review $record): string => str($record->body)->limit(140)->toString())
                    ->wrap()
                    ->searchable(['title', 'body']),
                TextColumn::make('product.name')
                    ->label('Product')
                    ->url(fn (Review $record): string => ProductResource::getUrl('edit', ['record' => $record->product_id]))
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Customer')
                    ->description(fn (Review $record): string => $record->user->email)
                    ->searchable(['name', 'email']),
                IconColumn::make('order_item_id')
                    ->label('Verified')
                    ->state(fn (Review $record): bool => $record->isVerifiedPurchase())
                    ->boolean(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ReviewStatus $state): string => $state->label())
                    ->color(fn (ReviewStatus $state): string => $state->color()),
                TextColumn::make('created_at')
                    ->label('Written')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('rating')
                    ->options([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star']),
                SelectFilter::make('product')
                    ->relationship('product', 'name')
                    ->searchable(),
            ])
            ->recordActions([
                ReviewActions::approve(),
                ReviewActions::reject(),
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ReviewActions::bulkApprove(),
                    ReviewActions::bulkReject(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
