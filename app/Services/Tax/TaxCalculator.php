<?php

declare(strict_types=1);

namespace App\Services\Tax;

use App\Models\Promotion;
use App\Services\Cart\Cart;
use App\Support\Money;

/**
 * Works out the VAT contained in tax-inclusive prices.
 *
 * The order discount is first split across the lines it applies to, in proportion to their
 * totals and without losing a cent ({@see Money::allocate()}). Each line's VAT is then taken
 * from what the customer actually pays for it, and delivery is taxed at the same rate. The
 * order's VAT is the sum of those parts, so the lines on an invoice always add up to it.
 */
class TaxCalculator
{
    /**
     * @param  array<int|string, Money>  $lineTotals  Gross line totals, before the discount.
     * @param  array<int|string, int>  $discountWeights  How the discount is shared; omit to share it across every line by total.
     */
    public function calculate(array $lineTotals, Money $discount, Money $shipping, int $rateBps, array $discountWeights = []): TaxBreakdown
    {
        $currency = $shipping->currency;
        $lineDiscounts = $this->allocateDiscount($lineTotals, $discount, $discountWeights);

        $lineTaxes = [];
        foreach ($lineTotals as $key => $lineTotal) {
            $paid = $lineTotal->subtract($lineDiscounts[$key] ?? Money::zero($currency))->clampToZero();
            $lineTaxes[$key] = $paid->includedTax($rateBps);
        }

        $shippingTax = $shipping->includedTax($rateBps);

        return new TaxBreakdown(
            rateBps: $rateBps,
            lineDiscounts: $lineDiscounts,
            lineTaxes: $lineTaxes,
            shippingTax: $shippingTax,
            total: Money::sum($lineTaxes, $currency)->add($shippingTax),
        );
    }

    /**
     * The VAT in a bag, with the discount carried by the lines its promotion targets.
     */
    public function forCart(Cart $cart, ?Promotion $promotion, Money $discount, Money $shipping, int $rateBps): TaxBreakdown
    {
        $lineTotals = [];
        $weights = [];
        $eligibleProductIds = $promotion?->eligibleProductIds();

        foreach ($cart->lines as $line) {
            $lineTotal = $line->lineTotal();
            $lineTotals[$line->variant->id] = $lineTotal;
            $weights[$line->variant->id] = $eligibleProductIds === null || in_array($line->variant->product_id, $eligibleProductIds, true)
                ? $lineTotal->cents
                : 0;
        }

        return $this->calculate($lineTotals, $discount, $shipping, $rateBps, $weights);
    }

    /**
     * @param  array<int|string, Money>  $lineTotals
     * @param  array<int|string, int>  $weights
     * @return array<int|string, Money>
     */
    private function allocateDiscount(array $lineTotals, Money $discount, array $weights): array
    {
        if ($weights === [] || array_sum($weights) <= 0) {
            $weights = array_map(fn (Money $total): int => max(0, $total->cents), $lineTotals);
        }

        if (! $discount->isPositive() || array_sum($weights) <= 0) {
            return array_map(fn (): Money => Money::zero($discount->currency), $lineTotals);
        }

        return $discount->allocate($weights);
    }
}
