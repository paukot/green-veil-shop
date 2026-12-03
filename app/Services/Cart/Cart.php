<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Support\Money;

/**
 * A loaded bag: purchasable lines only, priced at current prices.
 */
final readonly class Cart
{
    /**
     * @param  list<CartLine>  $lines
     */
    public function __construct(
        public array $lines = [],
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** Number of units, for badges. */
    public function count(): int
    {
        return array_sum(array_map(fn (CartLine $line): int => $line->quantity, $this->lines));
    }

    public function subtotal(): Money
    {
        return Money::sum(array_map(fn (CartLine $line): Money => $line->lineTotal(), $this->lines));
    }

    /**
     * Subtotal of the lines belonging to the given products (a targeted promotion's scope).
     *
     * @param  array<int, int>  $productIds
     */
    public function subtotalForProducts(array $productIds): Money
    {
        return Money::sum(array_map(
            fn (CartLine $line): Money => $line->lineTotal(),
            array_filter($this->lines, fn (CartLine $line): bool => in_array($line->variant->product_id, $productIds, true)),
        ));
    }
}
