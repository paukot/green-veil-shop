<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Payments\Stripe\StripeGateway;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        $stripeBase = StripeGateway::dashboardUrl();

        return [
            Action::make('viewInStripe')
                ->label('View in Stripe')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(
                    fn (Order $record): ?string => $record->stripe_payment_intent_id
                        ? "{$stripeBase}payments/{$record->stripe_payment_intent_id}"
                        : ($record->stripe_session_id ? "{$stripeBase}checkout/sessions/{$record->stripe_session_id}" : null),
                    shouldOpenInNewTab: true
                )
                ->visible(fn (Order $record): bool => filled($record->stripe_payment_intent_id) || filled($record->stripe_session_id)),

            OrderActions::downloadInvoice(),

            OrderActions::confirmOfflinePayment(),

            OrderActions::markShipped(),

            OrderActions::markDelivered(),

            OrderActions::refund(),

            OrderActions::cancel(),
        ];
    }
}
