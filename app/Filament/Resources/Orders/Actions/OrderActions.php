<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\MarkOfflinePaymentReceived;
use App\Actions\Orders\RefundOrder;
use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Filament\Forms\MoneyInput;
use App\Models\AdminUser;
use App\Models\Order;
use App\Services\Documents\OrderDocuments;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;

/**
 * Order actions shared by the orders table and the edit page.
 *
 * Each one goes through an action class, so the move is checked against the order's allowed
 * transitions and recorded in its history with the admin who made it.
 */
class OrderActions
{
    public static function markShipped(): Action
    {
        return self::fulfilment('markShipped', 'Mark Shipped', 'heroicon-o-truck', 'info', OrderStatus::Shipped, 'Order marked as shipped');
    }

    public static function markDelivered(): Action
    {
        return self::fulfilment('markDelivered', 'Mark Delivered', 'heroicon-o-check-badge', 'success', OrderStatus::Delivered, 'Order marked as delivered');
    }

    public static function confirmOfflinePayment(): Action
    {
        return Action::make('confirmOfflinePayment')
            ->label(fn (Order $record): string => $record->paymentDriver() === 'cod' ? 'Cash Collected' : 'Transfer Received')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription('Record that the money for this order has arrived. An order awaiting payment moves on to processing.')
            ->visible(fn (Order $record): bool => $record->paymentDriver() !== 'stripe'
                && $record->payment_status->canTransitionTo(PaymentStatus::Paid))
            ->action(function (Order $record, MarkOfflinePaymentReceived $markOfflinePaymentReceived): void {
                self::attempt(fn () => $markOfflinePaymentReceived->execute($record, self::admin()), 'Payment recorded');
            });
    }

    public static function downloadInvoice(): Action
    {
        return Action::make('downloadInvoice')
            ->label('Invoice PDF')
            ->icon('heroicon-o-document-arrow-down')
            ->color('gray')
            ->visible(fn (Order $record): bool => $record->invoice_number !== null)
            ->action(fn (Order $record, OrderDocuments $documents) => $documents->downloadInvoice($record));
    }

    public static function refund(): Action
    {
        return Action::make('refund')
            ->label('Refund')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->modalHeading(fn (Order $record): string => "Refund Order #{$record->number}")
            ->modalDescription('Process a full or partial refund. If this order was paid via Stripe, the refund is executed directly with the Stripe gateway.')
            ->visible(fn (Order $record): bool => $record->payment_status->isCaptured()
                && $record->refundableAmount()->isPositive())
            ->schema([
                MoneyInput::make('amount_cents')
                    ->label('Refund Amount')
                    ->required()
                    ->default(fn (Order $record): int => $record->refundableAmount()->cents)
                    ->minValue(0.01)
                    ->maxValue(fn (Order $record): string => $record->refundableAmount()->toDecimal())
                    ->helperText(fn (Order $record): string => 'Remaining refundable balance is '.$record->refundableAmount()->format()
                        .' of '.$record->total->format().'.'),
                Select::make('reason')
                    ->label('Reason')
                    ->options([
                        'requested_by_customer' => 'Customer requested',
                        'duplicate' => 'Duplicate payment',
                        'fraudulent' => 'Fraudulent',
                    ])
                    ->default('requested_by_customer'),
                Toggle::make('restore_inventory')
                    ->label('Restock products into inventory')
                    ->default(fn (Order $record): bool => ! $record->status->hasShipped())
                    ->helperText('Return the order\'s quantities to stock, for example when goods come back. This happens at most once per order.'),
            ])
            ->action(function (array $data, Order $record, RefundOrder $refundOrder): void {
                $amount = Money::ofCents((int) $data['amount_cents'], $record->currency);

                $result = $refundOrder->execute(
                    $record,
                    $amount,
                    $data['reason'] ?? 'requested_by_customer',
                    restock: ! empty($data['restore_inventory']),
                    admin: self::admin(),
                );

                if (! $result->successful) {
                    Notification::make()
                        ->title('Refund Failed')
                        ->body($result->errorMessage ?? 'Unable to process refund with gateway.')
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Refund Processed')
                    ->body('Refund of '.$amount->format().' was successfully recorded.')
                    ->success()
                    ->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancelOrder')
            ->label('Cancel Order')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Cancel Order')
            ->modalDescription('Cancel this unpaid order? Its reserved stock and promotion use are given back. A paid order is closed with a refund instead.')
            ->visible(fn (Order $record): bool => $record->isCancellable())
            ->action(function (Order $record, CancelOrder $cancelOrder): void {
                self::attempt(
                    fn () => $cancelOrder->execute($record, 'Cancelled by staff.', self::admin()),
                    'Order cancelled and inventory released',
                );
            });
    }

    private static function fulfilment(string $name, string $label, string $icon, string $color, OrderStatus $to, string $successTitle): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->visible(fn (Order $record): bool => $record->status->canTransitionTo($to))
            ->action(function (Order $record, TransitionOrder $transitionOrder) use ($to, $successTitle): void {
                self::attempt(fn () => $transitionOrder->execute($record, $to, actor: self::admin()), $successTitle);
            });
    }

    /**
     * Run the change and report it. A rejected transition means someone else changed the order
     * since the page loaded, so the message tells the admin to reload rather than failing loudly.
     */
    private static function attempt(callable $change, string $successTitle): void
    {
        try {
            $change();
        } catch (InvalidOrderTransition $e) {
            Notification::make()->title('Order not updated')->body($e->getMessage().' Reload the page to see its current state.')->danger()->send();

            return;
        }

        Notification::make()->title($successTitle)->success()->send();
    }

    private static function admin(): ?AdminUser
    {
        $user = Filament::auth()->user();

        return $user instanceof AdminUser ? $user : null;
    }
}
