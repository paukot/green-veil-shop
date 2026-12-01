<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Enums\ReviewStatus;
use App\Models\Review;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReviewInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Review')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('rating')
                            ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', Review::MAX_RATING - $state).' ('.$state.'/'.Review::MAX_RATING.')'),
                        TextEntry::make('title')->placeholder('No title'),
                        TextEntry::make('body')->label('Text')->columnSpanFull(),
                    ])
                    ->columns(2),
                TextEntry::make('product.name')->label('Product'),
                TextEntry::make('user.name')->label('Customer'),
                TextEntry::make('orderItem.order.number')
                    ->label('Verified purchase')
                    ->placeholder('Not linked to an order'),
                TextEntry::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ReviewStatus $state): string => $state->label())
                    ->color(fn (ReviewStatus $state): string => $state->color()),
                TextEntry::make('moderator.name')
                    ->label('Moderated by')
                    ->placeholder('—'),
                TextEntry::make('moderated_at')
                    ->label('Moderated at')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('—'),
            ]);
    }
}
