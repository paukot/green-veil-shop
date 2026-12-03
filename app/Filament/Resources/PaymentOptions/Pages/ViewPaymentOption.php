<?php

declare(strict_types=1);

namespace App\Filament\Resources\PaymentOptions\Pages;

use App\Filament\Resources\PaymentOptions\PaymentOptionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** The record's form read-only, for roles that may look but not edit (the demo admin). */
class ViewPaymentOption extends ViewRecord
{
    protected static string $resource = PaymentOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
