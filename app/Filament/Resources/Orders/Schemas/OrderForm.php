<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Forms\MoneyInput;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        $isTest = str_starts_with((string) config('services.stripe.secret'), 'sk_test_') || app()->environment('local', 'testing');
        $stripeBase = $isTest ? 'https://dashboard.stripe.com/test/' : 'https://dashboard.stripe.com/';

        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(2)
                    ->schema([
                        Section::make('Order Information')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('number')
                                            ->label('Order Number')
                                            ->disabled(),
                                        // Read-only: statuses change through the header actions, which
                                        // check the move is allowed and record it in the history.
                                        Select::make('status')
                                            ->label('Order Status')
                                            ->options(OrderStatus::class)
                                            ->disabled()
                                            ->helperText('Change it with the actions at the top of the page.'),
                                        Select::make('payment_status')
                                            ->label('Payment Status')
                                            ->options(PaymentStatus::class)
                                            ->disabled(),
                                        TextInput::make('currency')
                                            ->label('Currency')
                                            ->disabled(),
                                        DateTimePicker::make('placed_at')
                                            ->label('Placed At')
                                            ->timezone('Europe/Warsaw')
                                            ->displayFormat('d.m.Y H:i')
                                            ->seconds(false)
                                            ->native(false)
                                            ->disabled(),
                                        DateTimePicker::make('paid_at')
                                            ->label('Paid At')
                                            ->timezone('Europe/Warsaw')
                                            ->displayFormat('d.m.Y H:i')
                                            ->seconds(false)
                                            ->native(false)
                                            ->disabled()
                                            ->placeholder('Unpaid'),
                                    ]),
                            ]),

                        Section::make('Payment & Gateway Details')
                            ->description(fn (?Order $record): string => $record
                                ? match ($record->payment_status) {
                                    PaymentStatus::Paid => "Payment completed & confirmed ({$record->stripeEvents()->count()} Stripe audit events logged).",
                                    PaymentStatus::Unpaid => 'Payment pending customer completion / gateway confirmation.',
                                    PaymentStatus::Failed, PaymentStatus::Expired => 'Payment failed or expired.',
                                    PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded => 'Refund processed for this order.',
                                }
                                : 'Payment gateway lifecycle details.'
                            )
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('paymentOption.name')
                                            ->label('Payment Method')
                                            ->disabled()
                                            ->placeholder('—'),
                                        TextInput::make('payment_flow_stage')
                                            ->label('Payment Lifecycle Flow')
                                            ->disabled()
                                            ->placeholder('—')
                                            ->formatStateUsing(function (?string $state, ?Order $record): string {
                                                if (! $record) {
                                                    return '—';
                                                }

                                                $driver = $record->paymentDriver();
                                                if ($driver !== 'stripe') {
                                                    return strtoupper($driver).' - '.$record->payment_status->label();
                                                }

                                                if ($record->payment_status === PaymentStatus::Paid) {
                                                    return 'Paid';
                                                }

                                                if ($record->stripe_session_id) {
                                                    return 'Awaiting Payment';
                                                }

                                                return $record->payment_status->label();
                                            }),
                                        TextInput::make('stripe_session_id')
                                            ->label('Stripe Checkout Session ID')
                                            ->disabled()
                                            ->placeholder('—')
                                            ->suffixAction(
                                                Action::make('openStripeSession')
                                                    ->icon('heroicon-o-arrow-top-right-on-square')
                                                    ->tooltip('Open Session in Stripe Dashboard')
                                                    ->url(fn (?string $state): ?string => $state ? "{$stripeBase}checkout/sessions/{$state}" : null, shouldOpenInNewTab: true)
                                                    ->visible(fn (?string $state): bool => filled($state)),
                                            ),
                                        TextInput::make('stripe_payment_intent_id')
                                            ->label('Stripe Payment Intent ID')
                                            ->disabled()
                                            ->placeholder('—')
                                            ->suffixAction(
                                                Action::make('openStripePaymentIntent')
                                                    ->icon('heroicon-o-arrow-top-right-on-square')
                                                    ->tooltip('Open Payment in Stripe Dashboard')
                                                    ->url(fn (?string $state): ?string => $state ? "{$stripeBase}payments/{$state}" : null, shouldOpenInNewTab: true)
                                                    ->visible(fn (?string $state): bool => filled($state)),
                                            ),
                                        TextInput::make('stripe_charge_id')
                                            ->label('Stripe Charge ID')
                                            ->disabled()
                                            ->placeholder('—'),
                                    ]),
                            ]),

                        Section::make('Amounts')
                            ->description(fn (?Order $record): string => $record?->invoice_number ? "Invoice {$record->invoice_number}" : 'No invoice yet: issued once the order is paid.')
                            ->schema([
                                Grid::make(5)
                                    ->schema([
                                        MoneyInput::make('subtotal_cents')
                                            ->label('Subtotal')
                                            ->disabled(),
                                        MoneyInput::make('shipping_cents')
                                            ->label('Delivery')
                                            ->disabled(),
                                        MoneyInput::make('discount_cents')
                                            ->label('Discount')
                                            ->disabled(),
                                        MoneyInput::make('tax_cents')
                                            ->label('VAT included')
                                            ->helperText(fn (?Order $record): ?string => $record
                                                ? $record->formattedTaxRate().' for '.($record->shipping_country ?? '—').', of which delivery '.$record->shipping_tax->format()
                                                : null)
                                            ->disabled(),
                                        MoneyInput::make('total_cents')
                                            ->label('Total')
                                            ->disabled()
                                            ->extraAttributes(['class' => 'font-bold']),
                                    ]),
                            ]),

                        Section::make('Notes')
                            ->schema([
                                Textarea::make('notes')
                                    ->label('Order Notes')
                                    ->rows(3)
                                    ->nullable(),
                            ]),
                    ]),

                Grid::make(1)
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Customer')
                            ->schema([
                                TextInput::make('customer_name')
                                    ->label('Name')
                                    ->disabled(),
                                TextInput::make('customer_email')
                                    ->label('Email')
                                    ->disabled(),
                                TextInput::make('customer_phone')
                                    ->label('Phone')
                                    ->disabled()
                                    ->placeholder('—'),
                            ]),

                        Section::make('Delivery')
                            ->schema([
                                TextInput::make('deliveryOption.name')
                                    ->label('Delivery Method')
                                    ->disabled()
                                    ->placeholder('—'),
                            ]),
                    ]),
            ]);
    }
}
