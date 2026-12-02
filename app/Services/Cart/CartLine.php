<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use LogicException;

/**
 * One variant in the bag and how many of it, priced at the variant's current price.
 */
final readonly class CartLine
{
    public function __construct(
        public ProductVariant $variant,
        public int $quantity,
    ) {}

    public function product(): Product
    {
        return $this->variant->product ?? throw new LogicException("Variant {$this->variant->id} was loaded without its product.");
    }

    public function lineTotal(): Money
    {
        return $this->variant->price->multiply($this->quantity);
    }
}
