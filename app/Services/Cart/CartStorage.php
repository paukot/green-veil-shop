<?php

declare(strict_types=1);

namespace App\Services\Cart;

/**
 * Where a bag's quantities live: the session for guests, the database for customers.
 */
interface CartStorage
{
    /**
     * @return array<int, int> Quantity keyed by product variant ID, in the order added.
     */
    public function quantities(): array;

    public function set(int $variantId, int $quantity): void;

    public function remove(int $variantId): void;

    /**
     * Replace the whole bag.
     *
     * @param  array<int, int>  $quantities  Quantity keyed by product variant ID.
     */
    public function replace(array $quantities): void;

    public function clear(): void;
}
