<?php

declare(strict_types=1);

namespace App\Casts;

use App\Support\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Exposes an integer `*_cents` column as a {@see Money} attribute.
 *
 * Usage: `'price' => MoneyCast::class.':price_cents'`. The column keeps its own name, so the
 * schema says what it stores, while code reads `$variant->price->format()`. The currency comes
 * from the model's `currency` column when it has one, otherwise from `config('shop.currency')`.
 *
 * @implements CastsAttributes<Money|null, Money|int|null>
 */
class MoneyCast implements CastsAttributes
{
    /**
     * Eloquent writes cached cast objects back to their columns on save. Money is immutable, so
     * caching buys nothing, and with it a `$order->refunded` read before an update of
     * `refunded_cents` would silently restore the old amount.
     */
    public bool $withoutObjectCaching = true;

    public function __construct(
        private string $column,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        $cents = $attributes[$this->column] ?? null;

        if ($cents === null) {
            return null;
        }

        $currency = $attributes['currency'] ?? null;

        return Money::ofCents((int) $cents, is_string($currency) ? $currency : null);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, int|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        return [$this->column => $value instanceof Money ? $value->cents : $value];
    }
}
