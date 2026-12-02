<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\CartItem;
use App\Models\User;

class DatabaseCartStorage implements CartStorage
{
    public function __construct(
        private User $user,
    ) {}

    public function quantities(): array
    {
        /** @var array<int, int> $quantities */
        $quantities = CartItem::query()
            ->where('user_id', $this->user->id)
            ->orderBy('id')
            ->pluck('quantity', 'product_variant_id')
            ->map(fn (mixed $quantity): int => (int) $quantity)
            ->all();

        return $quantities;
    }

    public function set(int $variantId, int $quantity): void
    {
        CartItem::query()->updateOrCreate(
            ['user_id' => $this->user->id, 'product_variant_id' => $variantId],
            ['quantity' => $quantity],
        );
    }

    public function remove(int $variantId): void
    {
        CartItem::query()
            ->where('user_id', $this->user->id)
            ->where('product_variant_id', $variantId)
            ->delete();
    }

    public function replace(array $quantities): void
    {
        CartItem::query()
            ->where('user_id', $this->user->id)
            ->whereNotIn('product_variant_id', array_keys($quantities))
            ->delete();

        foreach ($quantities as $variantId => $quantity) {
            $this->set($variantId, $quantity);
        }
    }

    public function clear(): void
    {
        CartItem::query()->where('user_id', $this->user->id)->delete();
    }
}
