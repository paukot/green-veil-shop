<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\AdminUser;
use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class InventoryAlertsTable extends BaseWidget
{
    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return AdminUser::current()?->hasCategoryAccess('shop') ?? false;
    }

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Inventory Alerts (Low Stock)')
            ->description('Active variants with ≤ 5 units in stock')
            ->query(
                ProductVariant::query()
                    ->with('product:id,name,main_image')
                    ->where('is_active', true)
                    ->where('track_inventory', true)
                    ->where('stock_quantity', '<=', 5)
                    ->whereHas('product', fn (Builder $query) => $query->where('is_active', true))
                    ->orderBy('stock_quantity')
            )
            ->columns([
                ImageColumn::make('product.main_image')
                    ->label('')
                    ->square()
                    ->defaultImageUrl(asset('images/placeholder.png')),
                TextColumn::make('product.name')
                    ->label('Product')
                    ->description(fn (ProductVariant $record): string => $record->name)
                    ->limit(22)
                    ->tooltip(fn (ProductVariant $record): string => $record->product->name ?? $record->name),
                TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->badge()
                    ->color(fn (int $state): string => $state === 0 ? 'danger' : 'warning')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'Out of stock' : "{$state} left"),
                TextColumn::make('price_cents')
                    ->label('Price')
                    ->money(config('shop.currency'), divideBy: 100),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Restock')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (ProductVariant $record): string => route('filament.admin.resources.products.edit', ['record' => $record->product_id])),
            ])
            ->paginated([5])
            ->emptyStateHeading('Inventory Healthy')
            ->emptyStateDescription('No tracked products currently have critical stock levels.')
            ->emptyStateIcon('heroicon-o-check-badge');
    }
}
