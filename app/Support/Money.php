<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Number;
use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An immutable amount of money in the currency's minor unit (cents for EUR).
 *
 * Amounts are integers end to end: the database stores cents, arithmetic stays in cents, and
 * Stripe receives cents. Floats only appear at the edges, when an admin types "12.50".
 *
 * Rounding is "half away from zero" (12.345 → 12.35, -12.345 → -12.35), the rule shoppers and
 * accountants expect, applied only where a fraction of a cent appears: percentages.
 */
final readonly class Money implements JsonSerializable, Stringable
{
    private function __construct(
        public int $cents,
        public string $currency,
    ) {}

    public static function ofCents(int $cents, ?string $currency = null): self
    {
        return new self($cents, self::normalizeCurrency($currency));
    }

    public static function zero(?string $currency = null): self
    {
        return self::ofCents(0, $currency);
    }

    /**
     * Parse a major-unit amount such as "12.50" or 12.5, as typed into a form.
     */
    public static function fromDecimal(string|int|float $amount, ?string $currency = null): self
    {
        if (is_string($amount) && ! is_numeric(trim($amount))) {
            throw new InvalidArgumentException("[{$amount}] is not a valid amount of money.");
        }

        return self::ofCents(self::roundHalfAwayFromZero((float) $amount * 100), $currency);
    }

    /**
     * Add up a list of amounts; an empty list is zero in the shop currency.
     *
     * @param  iterable<self>  $amounts
     */
    public static function sum(iterable $amounts, ?string $currency = null): self
    {
        $total = self::zero($currency);

        foreach ($amounts as $amount) {
            $total = $total->add($amount);
        }

        return $total;
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    public function multiply(int $factor): self
    {
        return new self($this->cents * $factor, $this->currency);
    }

    /**
     * A share of this amount in basis points (1 bp = 0.01 %, so 1500 = 15 %).
     */
    public function percentage(int $basisPoints): self
    {
        return new self(self::roundHalfAwayFromZero($this->cents * $basisPoints / 10_000), $this->currency);
    }

    /**
     * The tax contained in this tax-inclusive amount at a rate in basis points:
     * gross × rate / (1 + rate), rounded half away from zero.
     *
     * Integer arithmetic, so a €12.30 line at 23% is exactly €2.30 of VAT with no float drift.
     */
    public function includedTax(int $rateBasisPoints): self
    {
        if ($rateBasisPoints <= 0 || $this->cents === 0) {
            return new self(0, $this->currency);
        }

        $numerator = abs($this->cents) * $rateBasisPoints;
        $denominator = 10_000 + $rateBasisPoints;
        $cents = intdiv($numerator, $denominator);

        if (2 * ($numerator % $denominator) >= $denominator) {
            $cents++;
        }

        return new self(($this->cents < 0 ? -1 : 1) * $cents, $this->currency);
    }

    /**
     * Split this amount in proportion to the given weights without losing or inventing a cent.
     *
     * Each share is rounded down, then the leftover cents go to the shares with the largest
     * remainders (ties to the earliest). Used to spread an order discount across its lines.
     *
     * @param  array<array-key, int>  $weights
     * @return array<array-key, self> Shares keyed like the weights.
     */
    public function allocate(array $weights): array
    {
        if ($weights === []) {
            return [];
        }

        $totalWeight = array_sum($weights);

        if ($totalWeight <= 0 || min($weights) < 0) {
            throw new InvalidArgumentException('Allocation weights must be non-negative and add up to more than zero.');
        }

        $sign = $this->cents < 0 ? -1 : 1;
        $absoluteCents = abs($this->cents);

        $shares = [];
        $remainders = [];

        foreach ($weights as $key => $weight) {
            $exact = $absoluteCents * $weight;
            $shares[$key] = intdiv($exact, $totalWeight);
            $remainders[$key] = $exact % $totalWeight;
        }

        $leftover = $absoluteCents - array_sum($shares);

        // Stable sort keeps the earliest key first among equal remainders.
        $order = array_keys($remainders);
        usort($order, fn (int|string $a, int|string $b): int => $remainders[$b] <=> $remainders[$a]);

        foreach (array_slice($order, 0, $leftover) as $key) {
            $shares[$key]++;
        }

        return array_map(fn (int $cents): self => new self($sign * $cents, $this->currency), $shares);
    }

    public function min(self $other): self
    {
        $this->assertSameCurrency($other);

        return $this->cents <= $other->cents ? $this : $other;
    }

    /** Never below zero: a discount can wipe out a total, but not turn it into a payout. */
    public function clampToZero(): self
    {
        return $this->cents < 0 ? new self(0, $this->currency) : $this;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function isPositive(): bool
    {
        return $this->cents > 0;
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->cents === $other->cents;
    }

    public function greaterThan(self $other): bool
    {
        $this->assertSameCurrency($other);

        return $this->cents > $other->cents;
    }

    public function greaterThanOrEqual(self $other): bool
    {
        $this->assertSameCurrency($other);

        return $this->cents >= $other->cents;
    }

    public function lessThan(self $other): bool
    {
        $this->assertSameCurrency($other);

        return $this->cents < $other->cents;
    }

    /** "12.50": the major-unit amount as a string, for form fields and exports. */
    public function toDecimal(): string
    {
        $sign = $this->cents < 0 ? '-' : '';
        $absoluteCents = abs($this->cents);

        return $sign.intdiv($absoluteCents, 100).'.'.str_pad((string) ($absoluteCents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "€12.50", in the shop locale. */
    public function format(): string
    {
        return (string) Number::currency($this->cents / 100, in: $this->currency, locale: (string) config('shop.locale'));
    }

    /** The integer amount Stripe expects for two-decimal currencies. */
    public function toStripeAmount(): int
    {
        return $this->cents;
    }

    /**
     * @return array{cents: int, currency: string, formatted: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'cents' => $this->cents,
            'currency' => $this->currency,
            'formatted' => $this->format(),
        ];
    }

    public function __toString(): string
    {
        return $this->format();
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException("Cannot combine {$this->currency} with {$other->currency}.");
        }
    }

    private static function normalizeCurrency(?string $currency): string
    {
        return strtoupper($currency ?? (string) config('shop.currency', 'EUR'));
    }

    private static function roundHalfAwayFromZero(float $value): int
    {
        return (int) round($value, 0, PHP_ROUND_HALF_UP);
    }
}
