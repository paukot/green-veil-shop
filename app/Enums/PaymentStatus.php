<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum PaymentStatus: string implements HasColor, HasIcon, HasLabel
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    /**
     * The payment statuses this one may move to.
     *
     * A failed card can be retried within the same checkout, and an expired checkout can still
     * be paid when Stripe confirms a payment that started before the expiry. Staying on the same
     * status (a second partial refund, another declined card) is not a transition.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Unpaid => [self::Paid, self::Failed, self::Expired],
            self::Failed => [self::Paid, self::Expired],
            self::Expired => [self::Paid],
            self::Paid => [self::PartiallyRefunded, self::Refunded],
            self::PartiallyRefunded => [self::Refunded],
            self::Refunded => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Statuses of a checkout that hasn't been paid yet and can still be: never attempted, or
     * declined and open to another try.
     *
     * @return list<self>
     */
    public static function awaitingPayment(): array
    {
        return [self::Unpaid, self::Failed];
    }

    public function isAwaitingPayment(): bool
    {
        return in_array($this, self::awaitingPayment(), true);
    }

    /** Whether money was captured for the order, so cancelling it needs a refund instead. */
    public function isCaptured(): bool
    {
        return in_array($this, [self::Paid, self::PartiallyRefunded], true);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Expired => 'Expired',
            self::PartiallyRefunded => 'Partially Refunded',
            self::Refunded => 'Refunded',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Unpaid => 'danger',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Expired => 'gray',
            self::PartiallyRefunded => 'warning',
            self::Refunded => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Unpaid => Heroicon::OutlinedBanknotes,
            self::Paid => Heroicon::OutlinedCheckCircle,
            self::Failed => Heroicon::OutlinedExclamationTriangle,
            self::Expired => Heroicon::OutlinedClock,
            self::PartiallyRefunded, self::Refunded => Heroicon::OutlinedArrowUturnLeft,
        };
    }
}
