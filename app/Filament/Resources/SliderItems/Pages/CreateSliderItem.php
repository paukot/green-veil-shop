<?php

declare(strict_types=1);

namespace App\Filament\Resources\SliderItems\Pages;

use App\Filament\Resources\SliderItems\SliderItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSliderItem extends CreateRecord
{
    protected static string $resource = SliderItemResource::class;
}
