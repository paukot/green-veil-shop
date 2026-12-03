<?php

declare(strict_types=1);

namespace App\Enums;

use App\Actions\Orders\TransitionOrder;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Where an order is in fulfilment. Payment progress lives in {@see PaymentStatus}.
 *
 * Every change goes through {@see TransitionOrder}, which checks it against
 * {@see self::allowedTransitions()} and records it in the order's history.
 */
enum OrderStatus: string implements HasColor, HasIcon, HasLabel
{
    case PendingPayment = 'pending_payment';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /**
     * The statuses this one may move to.
     *
     * A cancelled order can still become refunded: money that arrives after an order expired
     * is recorded as paid and then has to be given back.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled, self::Refunded],
            self::Shipped => [self::Delivered, self::Refunded],
            self::Delivered => [self::Refunded],
            self::Cancelled => [self::Refunded],
            self::Refunded => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /** Whether the order has left the warehouse, so its stock is not put back on a refund. */
    public function hasShipped(): bool
    {
        return in_array($this, [self::Shipped, self::Delivered], true);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending Payment',
            self::Processing => 'Processing',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::Processing => 'info',
            self::Shipped => 'primary',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
            self::Refunded => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::PendingPayment => Heroicon::OutlinedClock,
            self::Processing => Heroicon::OutlinedCog6Tooth,
            self::Shipped => Heroicon::OutlinedTruck,
            self::Delivered => Heroicon::OutlinedCheckBadge,
            self::Cancelled => Heroicon::OutlinedXCircle,
            self::Refunded => Heroicon::OutlinedArrowUturnLeft,
        };
    }
}
