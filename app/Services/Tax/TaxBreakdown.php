<?php

declare(strict_types=1);

namespace App\Services\Tax;

use App\Support\Money;

/**
 * The VAT inside an order's or a bag's prices, line by line.
 *
 * Keys of the line arrays match the keys the caller passed in (variant ids for a bag).
 */
final readonly class TaxBreakdown
{
    /**
     * @param  array<int|string, Money>  $lineDiscounts  Each line's share of the order discount.
     * @param  array<int|string, Money>  $lineTaxes  VAT included in each line after its discount.
     */
    public function __construct(
        public int $rateBps,
        public array $lineDiscounts,
        public array $lineTaxes,
        public Money $shippingTax,
        public Money $total,
    ) {}

    public function goodsTax(): Money
    {
        return $this->total->subtract($this->shippingTax);
    }

    public function discountFor(int|string $key): Money
    {
        return $this->lineDiscounts[$key] ?? Money::zero($this->total->currency);
    }

    public function taxFor(int|string $key): Money
    {
        return $this->lineTaxes[$key] ?? Money::zero($this->total->currency);
    }
}
