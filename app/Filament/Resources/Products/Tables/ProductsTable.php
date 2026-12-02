<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Models\Product;
use App\Services\StorageImageService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('main_image')
                    ->label('Image')
                    ->square()
                    ->imageSize(48)
                    ->getStateUsing(fn (Product $record): ?string => app(StorageImageService::class)->getImage($record->main_image)),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('semibold'),
                TextColumn::make('brand.name')
                    ->label('Brand')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('min_price_cents')
                    ->label('From')
                    ->money(config('shop.currency'), divideBy: 100)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('rating_avg')
                    ->label('Rating')
                    ->formatStateUsing(fn (Product $record): string => number_format((float) $record->rating_avg, 1).'★ ('.$record->rating_count.')')
                    ->placeholder('No reviews')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('variants_count')
                    ->counts('variants')
                    ->label('Variants')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('variants_sum_stock_quantity')
                    ->sum('variants', 'stock_quantity')
                    ->label('Stock')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('brand_id')
                    ->label('Brand')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('classification')
                    ->label('Classification')
                    ->options(ProductForm::CLASSIFICATIONS),
                SelectFilter::make('gender')
                    ->label('Target Audience')
                    ->options(ProductForm::GENDERS),
                TernaryFilter::make('is_active')->label('Active'),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('duplicate')
                    ->label('Duplicate')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Duplicate Product')
                    ->modalDescription('Duplicate this product? The duplicate will be created as an inactive draft.')
                    ->action(function (Product $record): void {
                        $replica = $record->replicate(['variants_count', 'variants_sum_stock_quantity']);
                        $replica->name = $record->name.' (Copy)';
                        $replica->slug = Str::slug($replica->name).'-'.strtolower(Str::random(5));
                        $replica->is_active = false;
                        $replica->save();

                        // Variants are copied with fresh SKUs and no stock: a draft sells nothing.
                        foreach ($record->variants as $variant) {
                            $variantReplica = $variant->replicate();
                            $variantReplica->product_id = $replica->id;
                            $variantReplica->sku = $variant->sku.'-COPY';
                            $variantReplica->stock_quantity = 0;
                            $variantReplica->save();
                        }

                        if ($record->skinTypes()->exists()) {
                            $replica->skinTypes()->sync($record->skinTypes->pluck('id'));
                        }
                        if ($record->hairTypes()->exists()) {
                            $replica->hairTypes()->sync($record->hairTypes->pluck('id'));
                        }
                        if ($record->effects()->exists()) {
                            $replica->effects()->sync($record->effects->pluck('id'));
                        }
                        if ($record->ingredients()->exists()) {
                            $replica->ingredients()->sync($record->ingredients->pluck('id'));
                        }
                        if ($record->claims()->exists()) {
                            $replica->claims()->sync($record->claims->pluck('id'));
                        }

                        Notification::make()
                            ->title('Product Duplicated')
                            ->body("Created draft formulation '{$replica->name}'.")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
