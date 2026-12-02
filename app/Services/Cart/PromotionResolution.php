<?php

declare(strict_types=1);

namespace App\Services\Cart;

/**
 * The promotion a bag ends up with, and why a shopper's chosen promotion was dropped, if it was.
 */
final readonly class PromotionResolution
{
    public function __construct(
        public ?AppliedPromotion $applied = null,
        public ?string $rejection = null,
    ) {}

    public static function rejected(string $reason): self
    {
        return new self(rejection: $reason);
    }

    public function wasRejected(): bool
    {
        return $this->rejection !== null;
    }
}
