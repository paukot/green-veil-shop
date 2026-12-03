<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryOptions\Pages;

use App\Filament\Resources\DeliveryOptions\DeliveryOptionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** The record's form read-only, for roles that may look but not edit (the demo admin). */
class ViewDeliveryOption extends ViewRecord
{
    protected static string $resource = DeliveryOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
