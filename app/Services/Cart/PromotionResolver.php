<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Promotion;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Decides which promotion a bag gets. The cart page and order placement both ask here, so the
 * total a shopper sees is the total they are charged.
 *
 * The shopper's chosen promotion wins while it still applies. Without one, the automatic
 * promotion (one without a code) with the largest discount applies, the oldest on a tie.
 */
class PromotionResolver
{
    public function resolve(Cart $cart, ?Authenticatable $user, ?int $chosenPromotionId, ?string $customerEmail = null): PromotionResolution
    {
        if ($cart->isEmpty()) {
            return new PromotionResolution;
        }

        if ($chosenPromotionId !== null) {
            return $this->resolveChosen($cart, $user, $chosenPromotionId, $customerEmail);
        }

        return new PromotionResolution($this->bestAutomatic($cart, $user, $customerEmail));
    }

    private function resolveChosen(Cart $cart, ?Authenticatable $user, int $promotionId, ?string $customerEmail): PromotionResolution
    {
        $promotion = Promotion::query()->with('products:id')->find($promotionId);

        if (! $promotion || ! $promotion->isCurrentlyActive()) {
            return PromotionResolution::rejected('The promotional discount is no longer available and was removed.');
        }

        if (! $promotion->canBeUsedByUser($user, $customerEmail)) {
            return PromotionResolution::rejected('You have reached the usage limit for promotion '.($promotion->code ?? $promotion->name).'.');
        }

        if (! $promotion->meetsMinimumOrder($cart->subtotal())) {
            return PromotionResolution::rejected("Promotion '{$promotion->name}' was removed because your bag subtotal is below the minimum {$promotion->minimum_order?->format()}.");
        }

        $discount = $promotion->discountFor($cart);

        if (! $discount->isPositive()) {
            return PromotionResolution::rejected("Promotion '{$promotion->name}' was removed because your bag contains no qualifying items.");
        }

        return new PromotionResolution(new AppliedPromotion($promotion, $discount));
    }

    private function bestAutomatic(Cart $cart, ?Authenticatable $user, ?string $customerEmail): ?AppliedPromotion
    {
        $promotions = Promotion::query()
            ->active()
            ->whereNull('code')
            ->with('products:id')
            ->orderBy('id')
            ->get();

        $best = null;

        foreach ($promotions as $promotion) {
            if (! $promotion->canBeUsedByUser($user, $customerEmail)) {
                continue;
            }

            $discount = $promotion->discountFor($cart);

            if ($discount->isPositive() && ($best === null || $discount->greaterThan($best->discount))) {
                $best = new AppliedPromotion($promotion, $discount);
            }
        }

        return $best;
    }
}
