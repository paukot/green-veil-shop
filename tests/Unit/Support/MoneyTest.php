<?php

declare(strict_types=1);

use App\Support\Money;

describe('Money', function () {
    it('adds, subtracts and multiplies without leaving integer cents', function () {
        $price = Money::ofCents(1999, 'EUR');

        expect($price->multiply(3)->cents)->toBe(5997)
            ->and($price->add(Money::ofCents(1, 'EUR'))->cents)->toBe(2000)
            ->and($price->subtract(Money::ofCents(2999, 'EUR'))->cents)->toBe(-1000)
            ->and($price->subtract(Money::ofCents(2999, 'EUR'))->clampToZero()->isZero())->toBeTrue();
    });

    it('never changes the instance it is called on', function () {
        $price = Money::ofCents(1000, 'EUR');

        $price->add(Money::ofCents(500, 'EUR'));
        $price->multiply(4);
        $price->percentage(5000);

        expect($price->cents)->toBe(1000);
    });

    it('finds the VAT contained in a tax-inclusive amount', function (int $gross, int $rateBps, int $expectedTax) {
        expect(Money::ofCents($gross, 'EUR')->includedTax($rateBps)->cents)->toBe($expectedTax);
    })->with([
        '€12.30 at 23 % holds exactly €2.30' => [1230, 2300, 230],
        '€1.00 at 23 % rounds 18.7 cents up' => [100, 2300, 19],
        '€10.00 at 19 % rounds 159.66 cents up' => [1000, 1900, 160],
        'Finland 25.5 % on €99.99' => [9999, 2550, 2032],
        'an exact half cent rounds away from zero' => [3, 10000, 2],
        'a refund (negative) mirrors the sale' => [-1230, 2300, -230],
        'zero-rated export' => [5000, 0, 0],
        'nothing to tax' => [0, 2300, 0],
    ]);

    it('takes a percentage in basis points, rounding half away from zero', function (int $cents, int $basisPoints, int $expected) {
        expect(Money::ofCents($cents, 'EUR')->percentage($basisPoints)->cents)->toBe($expected);
    })->with([
        '10 % of €19.99' => [1999, 1000, 200],
        '15 % of €33.33' => [3333, 1500, 500],
        'half a cent rounds up' => [5, 1000, 1],
        'just under half rounds down' => [4, 1000, 0],
        'negative halves round away from zero' => [-5, 1000, -1],
        '12.5 % of €80' => [8000, 1250, 1000],
        'zero rate' => [4999, 0, 0],
        'full amount' => [4999, 10000, 4999],
    ]);

    it('allocates an amount across weights without losing or inventing a cent', function (int $cents, array $weights, array $expected) {
        $shares = Money::ofCents($cents, 'EUR')->allocate($weights);

        expect(array_map(fn (Money $share): int => $share->cents, $shares))->toBe($expected)
            ->and(array_sum(array_map(fn (Money $share): int => $share->cents, $shares)))->toBe($cents);
    })->with([
        'even split' => [900, [1, 1, 1], [300, 300, 300]],
        'leftover cent to the largest remainder' => [1000, [1, 1, 1], [334, 333, 333]],
        'proportional to line totals' => [500, [2000, 3000], [200, 300]],
        'odd discount over uneven lines' => [101, [1999, 3001], [40, 61]],
        'keys are kept' => [100, ['a' => 1, 'b' => 3], ['a' => 25, 'b' => 75]],
        'negative amounts' => [-1000, [1, 1, 1], [-334, -333, -333]],
    ]);

    it('parses major-unit input from forms', function (string|float $input, int $expected) {
        expect(Money::fromDecimal($input, 'EUR')->cents)->toBe($expected);
    })->with([
        ['12.50', 1250],
        ['19.99', 1999],
        [0.1 + 0.2, 30],
        ['0', 0],
        ['1234.5', 123450],
    ]);

    it('writes itself out as a decimal string', function (int $cents, string $expected) {
        expect(Money::ofCents($cents, 'EUR')->toDecimal())->toBe($expected);
    })->with([
        [1250, '12.50'],
        [5, '0.05'],
        [-1205, '-12.05'],
        [0, '0.00'],
    ]);

    it('refuses to combine different currencies', function () {
        Money::ofCents(100, 'EUR')->add(Money::ofCents(100, 'USD'));
    })->throws(InvalidArgumentException::class, 'Cannot combine EUR with USD.');

    it('refuses input that is not a number', function () {
        Money::fromDecimal('twelve', 'EUR');
    })->throws(InvalidArgumentException::class);

    it('sums a list and compares amounts', function () {
        $total = Money::sum([Money::ofCents(250, 'EUR'), Money::ofCents(750, 'EUR')], 'EUR');

        expect($total->cents)->toBe(1000)
            ->and($total->equals(Money::ofCents(1000, 'EUR')))->toBeTrue()
            ->and($total->greaterThan(Money::ofCents(999, 'EUR')))->toBeTrue()
            ->and($total->min(Money::ofCents(400, 'EUR'))->cents)->toBe(400)
            ->and(Money::sum([], 'EUR')->isZero())->toBeTrue();
    });
});
