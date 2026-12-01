<?php

namespace App\Enums;

enum PaymentStatus: string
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

    /** Whether money was captured for the order, so cancelling it needs a refund instead. */
    public function isCaptured(): bool
    {
        return in_array($this, [self::Paid, self::PartiallyRefunded], true);
    }

    public function label(): string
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

    public function color(): string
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
}
