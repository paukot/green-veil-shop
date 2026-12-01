<?php

namespace App\Services\Cart;

use App\Models\Promotion;
use App\Support\Money;

final readonly class AppliedPromotion
{
    public function __construct(
        public Promotion $promotion,
        public Money $discount,
    ) {}
}
