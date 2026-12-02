<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\StorageImageService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('path')
                    ->label('Image')
                    ->image()
                    ->required()
                    ->disk('public')
                    ->visibility('public')
                    ->directory('products/gallery')
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->label('Sort Order')
                    ->numeric()
                    ->integer()
                    ->default(0),
                Toggle::make('is_primary')
                    ->label('Primary Image'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('path')
            ->columns([
                ImageColumn::make('path')
                    ->label('Image')
                    ->getStateUsing(fn (ProductImage $record): ?string => app(StorageImageService::class)->getImage($record->path))
                    ->square(),
                IconColumn::make('is_primary')
                    ->label('Primary')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->headerActions([
                Action::make('create')
                    ->label('Add Image')
                    ->modalHeading('Add Image')
                    ->schema([
                        FileUpload::make('path')
                            ->label('Image')
                            ->image()
                            ->required()
                            ->disk('public')
                            ->visibility('public')
                            ->directory('products/gallery'),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->integer()
                            ->default(0),
                        Toggle::make('is_primary'),
                    ])
                    ->action(function (array $data, RelationManager $livewire): void {
                        $owner = $livewire->getOwnerRecord();
                        if ($owner instanceof Product) {
                            $owner->images()->create($data);
                        }
                    }),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
