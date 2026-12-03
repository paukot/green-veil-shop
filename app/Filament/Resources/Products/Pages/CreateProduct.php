<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * Create the product together with its first, default variant.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var array<string, mixed> $defaultVariant */
        $defaultVariant = Arr::pull($data, 'default_variant', []);

        return DB::transaction(function () use ($data, $defaultVariant): Product {
            /** @var Product $product */
            $product = parent::handleRecordCreation($data);

            $product->variants()->create([...$defaultVariant, 'is_default' => true]);

            return $product;
        });
    }
}
