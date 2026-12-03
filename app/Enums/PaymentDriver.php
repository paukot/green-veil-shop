<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * How an order is paid: online through Stripe, or offline with staff confirming the money.
 */
enum PaymentDriver: string implements HasColor, HasDescription, HasLabel
{
    case Stripe = 'stripe';
    case BankTransfer = 'bank_transfer';
    case CashOnDelivery = 'cod';

    /** Money moves outside the shop, so staff record it by hand. */
    public function isOffline(): bool
    {
        return $this !== self::Stripe;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Stripe => 'Stripe',
            self::BankTransfer => 'Bank Transfer',
            self::CashOnDelivery => 'Cash on Delivery',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Stripe => 'Credit / debit cards, Apple Pay, Link',
            self::BankTransfer => 'Offline SEPA / wire transfer',
            self::CashOnDelivery => 'Paid to the courier at the door',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Stripe => 'success',
            self::BankTransfer => 'info',
            self::CashOnDelivery => 'warning',
        };
    }
}
