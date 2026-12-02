<?php

declare(strict_types=1);

namespace App\Filament\Resources\DeliveryOptions\Pages;

use App\Filament\Resources\DeliveryOptions\DeliveryOptionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDeliveryOption extends CreateRecord
{
    protected static string $resource = DeliveryOptionResource::class;
}
