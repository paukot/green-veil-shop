<?php

declare(strict_types=1);

use App\Services\Tax\TaxCalculator;
use App\Support\Money;

function eur(int $cents): Money
{
    return Money::ofCents($cents, 'EUR');
}

it('makes the line VAT and delivery VAT add up to the order VAT', function (array $lineCents, int $discountCents, int $shippingCents, int $rateBps) {
    $lines = array_map(eur(...), $lineCents);

    $tax = (new TaxCalculator)->calculate($lines, eur($discountCents), eur($shippingCents), $rateBps);

    $sumOfParts = array_sum(array_map(fn (Money $m): int => $m->cents, $tax->lineTaxes)) + $tax->shippingTax->cents;
    expect($tax->total->cents)->toBe($sumOfParts);
    expect(array_sum(array_map(fn (Money $m): int => $m->cents, $tax->lineDiscounts)))->toBe($discountCents);

    // Whatever the rounding per line, the order VAT stays within a cent per part of the exact figure.
    $gross = array_sum($lineCents) - $discountCents + $shippingCents;
    $exact = $gross * $rateBps / (10_000 + $rateBps);
    expect(abs($tax->total->cents - $exact))->toBeLessThanOrEqual(count($lineCents) + 1);
})->with([
    'Ireland, three lines, 20 % off' => [[3333, 1999, 4567], 1980, 499, 2300],
    'Germany, one line, free delivery' => [[12769], 2554, 0, 1900],
    'Finland, odd cents' => [[101, 103, 107], 31, 395, 2550],
    'export outside the EU' => [[5000, 2500], 0, 900, 0],
]);

it('takes a line\'s VAT from what was paid for it after its share of the discount', function () {
    $tax = (new TaxCalculator)->calculate([eur(10000), eur(5000)], eur(1500), eur(0), 2300);

    expect($tax->discountFor(0)->cents)->toBe(1000)
        ->and($tax->discountFor(1)->cents)->toBe(500)
        // (100.00 − 10.00) × 23 / 123 = 16.83
        ->and($tax->taxFor(0)->cents)->toBe(1683)
        ->and($tax->taxFor(1)->cents)->toBe(841);
});

it('puts a targeted discount only on the lines it targets', function () {
    $tax = (new TaxCalculator)->calculate(
        ['serum' => eur(4000), 'balm' => eur(2000)],
        eur(800),
        eur(0),
        2300,
        ['serum' => 4000, 'balm' => 0],
    );

    expect($tax->discountFor('serum')->cents)->toBe(800)
        ->and($tax->discountFor('balm')->cents)->toBe(0)
        ->and($tax->taxFor('balm')->cents)->toBe(374);
});
