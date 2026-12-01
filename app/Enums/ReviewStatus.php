<?php

namespace App\Enums;

/**
 * Where a review is in moderation. Only approved reviews are shown and counted in a product's rating.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting moderation',
            self::Approved => 'Published',
            self::Rejected => 'Not published',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
