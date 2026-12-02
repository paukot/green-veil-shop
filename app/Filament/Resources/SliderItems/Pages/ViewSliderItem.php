<?php

declare(strict_types=1);

namespace App\Filament\Resources\SliderItems\Pages;

use App\Filament\Resources\SliderItems\SliderItemResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** The record's form read-only, for roles that may look but not edit (the demo admin). */
class ViewSliderItem extends ViewRecord
{
    protected static string $resource = SliderItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
