<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        $isTest = str_starts_with((string) config('services.stripe.secret'), 'sk_test_') || app()->environment('local', 'testing');
        $stripeBase = $isTest ? 'https://dashboard.stripe.com/test/' : 'https://dashboard.stripe.com/';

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
