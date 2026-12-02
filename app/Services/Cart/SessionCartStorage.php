<?php

declare(strict_types=1);

namespace App\Services\Cart;

use Illuminate\Contracts\Session\Session;

class SessionCartStorage implements CartStorage
{
    public const string SESSION_KEY = 'cart';

    public function __construct(
        private Session $session,
    ) {}

    public function quantities(): array
    {
        return self::normalize($this->session->get(self::SESSION_KEY, []));
    }

    /**
     * Read a stored session bag defensively: anything but positive variant ID => quantity pairs is dropped.
     *
     * @return array<int, int>
     */
    public static function normalize(mixed $stored): array
    {
        if (! is_array($stored)) {
            return [];
        }

        $quantities = [];

        foreach ($stored as $variantId => $quantity) {
            if (is_numeric($variantId) && is_numeric($quantity) && (int) $variantId > 0 && (int) $quantity > 0) {
                $quantities[(int) $variantId] = (int) $quantity;
            }
        }

        return $quantities;
    }

    public function set(int $variantId, int $quantity): void
    {
        $quantities = $this->quantities();
        $quantities[$variantId] = $quantity;

        $this->replace($quantities);
    }

    public function remove(int $variantId): void
    {
        $quantities = $this->quantities();
        unset($quantities[$variantId]);

        $this->replace($quantities);
    }

    public function replace(array $quantities): void
    {
        $this->session->put(self::SESSION_KEY, $quantities);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }
}
