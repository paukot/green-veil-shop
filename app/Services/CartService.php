<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Resources\CartLineResource;
use App\Http\Resources\DeliveryOptionResource;
use App\Models\Country;
use App\Models\DeliveryOption;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\User;
use App\Services\Cart\AppliedPromotion;
use App\Services\Cart\Cart;
use App\Services\Cart\CartLine;
use App\Services\Cart\CartStorage;
use App\Services\Cart\DatabaseCartStorage;
use App\Services\Cart\PromotionResolution;
use App\Services\Cart\PromotionResolver;
use App\Services\Cart\SessionCartStorage;
use App\Services\Tax\TaxCalculator;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The shopper's bag: loading it, changing it, and pricing it with its promotion.
 *
 * Quantities live in a {@see CartStorage} (session for guests, database for customers) and are
 * always priced from the current variant rows, never from anything the browser sent.
 */
class CartService
{
    public const string PROMOTION_SESSION_KEY = 'applied_promotion_id';

    public function __construct(
        protected PromotionResolver $promotionResolver,
    ) {}

    public function storage(Request $request): CartStorage
    {
        $user = $request->user();

        return $user instanceof User
            ? new DatabaseCartStorage($user)
            : new SessionCartStorage($request->session());
    }

    /**
     * Load the bag, keeping only variants that can still be bought.
     */
    public function load(Request $request): Cart
    {
        return $this->cartFor($this->storage($request)->quantities());
    }

    /**
     * Price a set of quantities against the current catalogue.
     *
     * @param  array<int, int>  $quantities  Quantity keyed by product variant ID.
     */
    public function cartFor(array $quantities): Cart
    {
        if ($quantities === []) {
            return new Cart;
        }

        $variants = $this->purchasableVariants(array_keys($quantities))->get()->keyBy('id');

        $lines = [];

        foreach ($quantities as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            if ($variant instanceof ProductVariant) {
                $lines[] = new CartLine($variant, $quantity);
            }
        }

        return new Cart($lines);
    }

    /**
     * Active variants of active products, with what the bag shows of their product.
     *
     * @param  array<int, int>  $variantIds
     * @return Builder<ProductVariant>
     */
    public function purchasableVariants(array $variantIds): Builder
    {
        return ProductVariant::query()
            ->whereKey($variantIds)
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $query) => $query->where('is_active', true))
            ->with(['product' => fn ($query) => $query->with(['category:id,slug,name', 'brand:id,slug,name'])]);
    }

    /**
     * Item count, subtotal and free-delivery threshold for the header badge and mini bag.
     *
     * @return array{count: int, subtotal: Money, free_shipping_threshold: Money|null}
     */
    public function summary(Request $request): array
    {
        $cart = $this->load($request);

        return [
            'count' => $cart->count(),
            'subtotal' => $cart->subtotal(),
            'free_shipping_threshold' => $this->freeShippingThreshold(),
        ];
    }

    /**
     * The full bag as the cart page, mini cart and checkout show it.
     *
     * @param  list<string>  $warnings  Notes to show the shopper, e.g. from a reconciliation.
     * @return array{
     *     items: list<array<string, mixed>>,
     *     summary: array<string, mixed>,
     *     applied_promotion: array<string, mixed>|null,
     *     available_promotions: list<array<string, mixed>>,
     *     delivery_options: list<array<string, mixed>>,
     *     warnings: list<string>
     * }
     */
    public function overview(Request $request, array $warnings = []): array
    {
        $cart = $this->load($request);
        $subtotal = $cart->subtotal();

        $resolution = $this->resolvePromotion($request, $cart);

        if ($resolution->rejection !== null) {
            $warnings[] = $resolution->rejection;
        }

        $discount = $resolution->applied->discount ?? Money::zero();
        $freeShippingThreshold = $this->freeShippingThreshold();

        return [
            'items' => array_values(CartLineResource::collection($cart->lines)->resolve()),
            'summary' => [
                'count' => $cart->count(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal->subtract($discount)->clampToZero(),
                'free_shipping_threshold' => $freeShippingThreshold,
                'amount_until_free_shipping' => $freeShippingThreshold?->subtract($subtotal)->clampToZero() ?? Money::zero(),
                'qualifies_for_free_shipping' => $freeShippingThreshold !== null && $subtotal->greaterThanOrEqual($freeShippingThreshold),
            ],
            'applied_promotion' => $resolution->applied ? $this->appliedPromotionData($resolution->applied) : null,
            'available_promotions' => $this->availablePromotionsData($request, $cart, $resolution->applied?->promotion->id),
            'delivery_options' => $this->deliveryOptionsData($subtotal),
            'warnings' => $warnings,
        ];
    }

    /**
     * The VAT inside the bag's goods for each destination, with the current discount applied.
     *
     * Checkout shows the amount for the country the shopper picks and adds the delivery's share
     * itself (the same rounding as {@see Money::includedTax()}), so the figure matches what
     * PlaceOrder will store.
     *
     * @param  list<string>  $countryCodes
     * @return array{rates: array<string, int>, goods_tax: array<string, Money>}
     */
    public function vatByCountry(Request $request, array $countryCodes): array
    {
        $cart = $this->load($request);
        $applied = $this->resolvePromotion($request, $cart)->applied;
        $discount = $applied->discount ?? Money::zero();
        $taxCalculator = app(TaxCalculator::class);

        $rates = [];
        $goodsTax = [];
        $taxByRate = [];

        foreach ($countryCodes as $code) {
            $rate = Country::vatRateFor($code);
            $taxByRate[$rate] ??= $taxCalculator->forCart($cart, $applied?->promotion, $discount, Money::zero(), $rate)->total;
            $rates[$code] = $rate;
            $goodsTax[$code] = $taxByRate[$rate];
        }

        return ['rates' => $rates, 'goods_tax' => $goodsTax];
    }

    /**
     * Replace the bag with what the browser holds, reconciled against availability and stock.
     *
     * @param  array<int, array{variant_id: int, quantity: int}>  $items
     * @return array<string, mixed>
     */
    public function sync(Request $request, array $items): array
    {
        $requested = [];

        foreach ($items as $item) {
            $requested[(int) $item['variant_id']] = ($requested[(int) $item['variant_id']] ?? 0) + (int) $item['quantity'];
        }

        $cart = $this->cartFor($requested);
        $warnings = [];
        $reconciled = [];

        $loadedVariantIds = array_map(fn (CartLine $line): int => $line->variant->id, $cart->lines);

        foreach (array_diff(array_keys($requested), $loadedVariantIds) as $unavailableVariantId) {
            $name = ProductVariant::withTrashed()->with('product:id,name')->find($unavailableVariantId)?->product->name ?? "Item #{$unavailableVariantId}";
            $warnings[] = "{$name} is no longer available and was removed from your bag.";
        }

        foreach ($cart->lines as $line) {
            $available = $line->variant->availableQuantity();
            $name = $line->product()->name;

            if ($available === 0) {
                $warnings[] = "{$name} is currently out of stock and was removed from your bag.";

                continue;
            }

            $quantity = $available === null ? $line->quantity : min($line->quantity, $available);

            if ($quantity < $line->quantity) {
                $warnings[] = "Limited stock: {$name} quantity was adjusted to {$quantity} available.";
            }

            $reconciled[$line->variant->id] = $quantity;
        }

        $this->storage($request)->replace($reconciled);

        return $this->overview($request, $warnings);
    }

    /**
     * Add units of a variant, refusing more than the stock allows.
     *
     * @throws ValidationException
     */
    public function addItem(Request $request, int $variantId, int $quantity = 1): void
    {
        $variant = $this->findPurchasableVariant($variantId);
        $storage = $this->storage($request);
        $inBag = $storage->quantities()[$variantId] ?? 0;
        $available = $variant->availableQuantity();

        if ($available === 0) {
            throw ValidationException::withMessages(['variant_id' => ['This product is currently out of stock.']]);
        }

        if ($available !== null && $inBag + $quantity > $available) {
            $remaining = $available - $inBag;

            throw ValidationException::withMessages(['quantity' => [$remaining > 0
                ? "Only {$remaining} more units available in stock."
                : "You already have all {$available} available units in your bag."]]);
        }

        $storage->set($variantId, $inBag + $quantity);
    }

    /**
     * Set a line's quantity, refusing more than the stock allows.
     *
     * @throws ValidationException
     */
    public function updateItem(Request $request, int $variantId, int $quantity): void
    {
        $storage = $this->storage($request);

        abort_unless(array_key_exists($variantId, $storage->quantities()), 404, 'Cart item not found.');

        $variant = $this->purchasableVariants([$variantId])->first();

        if (! $variant) {
            $storage->remove($variantId);

            throw ValidationException::withMessages(['cart' => ['This product is no longer available and was removed from your bag.']]);
        }

        $available = $variant->availableQuantity();

        if ($available !== null && $quantity > $available) {
            throw ValidationException::withMessages(['quantity' => ["Only {$available} units available in stock."]]);
        }

        $storage->set($variantId, $quantity);
    }

    public function removeItem(Request $request, int $variantId): void
    {
        $this->storage($request)->remove($variantId);
    }

    /** Empty the bag and forget its promotion, e.g. once an order is placed. */
    public function clear(Request $request): void
    {
        $this->storage($request)->clear();

        if ($request->hasSession()) {
            $request->session()->forget([SessionCartStorage::SESSION_KEY, self::PROMOTION_SESSION_KEY]);
        }
    }

    /**
     * Move a guest bag into a customer's saved bag on sign-in, capped at the available stock.
     *
     * @param  array<mixed>  $guestCart  The guest session's cart, read before the session was regenerated.
     */
    public function mergeGuestCart(array $guestCart, User $user): void
    {
        $guestQuantities = SessionCartStorage::normalize($guestCart);

        if ($guestQuantities === []) {
            return;
        }

        $storage = new DatabaseCartStorage($user);
        $saved = $storage->quantities();

        foreach ($this->cartFor($guestQuantities)->lines as $line) {
            $variantId = $line->variant->id;
            $quantity = ($saved[$variantId] ?? 0) + $line->quantity;
            $available = $line->variant->availableQuantity();

            if ($available !== null) {
                $quantity = min($quantity, $available);
            }

            if ($quantity > 0) {
                $storage->set($variantId, $quantity);
            }
        }
    }

    /**
     * Resolve the bag's promotion, forgetting the shopper's choice once it no longer applies.
     */
    public function resolvePromotion(Request $request, Cart $cart, ?string $customerEmail = null): PromotionResolution
    {
        $chosenPromotionId = $request->hasSession() ? $request->session()->get(self::PROMOTION_SESSION_KEY) : null;

        $resolution = $this->promotionResolver->resolve(
            $cart,
            $request->user(),
            is_numeric($chosenPromotionId) ? (int) $chosenPromotionId : null,
            $customerEmail,
        );

        if ($resolution->wasRejected()) {
            $request->session()->forget(self::PROMOTION_SESSION_KEY);
        }

        return $resolution;
    }

    /**
     * Apply a promotion by code, or an automatic one by ID, replacing any previous choice.
     *
     * @return array{applied_promotion: array<string, mixed>, available_promotions: list<array<string, mixed>>, message: string}
     *
     * @throws ValidationException
     */
    public function applyPromotion(Request $request, ?string $code = null, ?int $promotionId = null): array
    {
        if (empty($code) && empty($promotionId)) {
            throw ValidationException::withMessages(['code' => 'Please provide a promotion code.']);
        }

        $query = Promotion::query()->active()->with('products:id');

        // Store offers are listed publicly with their own Apply button, which sends the ID.
        $promotion = ! empty($code)
            ? $query->byCode($code)->first()
            : $query->whereKey($promotionId)->first();

        if (! $promotion || ! $promotion->isCurrentlyActive()) {
            throw ValidationException::withMessages(['code' => 'The promotional code is invalid or has expired.']);
        }

        if (! $promotion->canBeUsedByUser($request->user())) {
            throw ValidationException::withMessages(['code' => 'You have already reached the maximum usage limit for this promotion.']);
        }

        $cart = $this->load($request);

        if ($cart->isEmpty()) {
            throw ValidationException::withMessages(['code' => 'Your shopping bag is empty. Add products before applying a promotion.']);
        }

        if (! $promotion->meetsMinimumOrder($cart->subtotal())) {
            throw ValidationException::withMessages(['code' => "This promotion requires a minimum order amount of {$promotion->minimum_order?->format()}."]);
        }

        $discount = $promotion->discountFor($cart);

        if (! $discount->isPositive()) {
            throw ValidationException::withMessages(['code' => 'None of the items in your shopping bag qualify for this promotion.']);
        }

        $request->session()->put(self::PROMOTION_SESSION_KEY, $promotion->id);

        return [
            'applied_promotion' => $this->appliedPromotionData(new AppliedPromotion($promotion, $discount)),
            'available_promotions' => $this->availablePromotionsData($request, $cart, $promotion->id),
            'message' => "Promotion '{$promotion->name}' applied successfully.",
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function removePromotion(Request $request): array
    {
        $request->session()->forget(self::PROMOTION_SESSION_KEY);

        return $this->availablePromotionsData($request, $this->load($request), null);
    }

    /**
     * The lowest subtotal any active delivery option ships free from, if one does.
     */
    public function freeShippingThreshold(): ?Money
    {
        $cents = DeliveryOption::getActiveOptions()
            ->whereNotNull('free_threshold_cents')
            ->min('free_threshold_cents');

        return $cents === null ? null : Money::ofCents((int) $cents);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function deliveryOptionsData(Money $subtotal): array
    {
        return array_values(DeliveryOption::getActiveOptions()
            ->map(fn (DeliveryOption $option): array => DeliveryOptionResource::make($option)->withSubtotal($subtotal)->resolve())
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function appliedPromotionData(AppliedPromotion $applied): array
    {
        $promotion = $applied->promotion;

        return [
            'id' => $promotion->id,
            'name' => $promotion->name,
            'description' => $promotion->description,
            'code' => $promotion->code,
            'discount_type' => $promotion->discount_type->value,
            'discount_value' => $promotion->discount_value,
            'minimum_order' => $promotion->minimum_order,
            'discount' => $applied->discount,
        ];
    }

    /**
     * Promotions the shopper could use, and how close the bag is to each.
     *
     * @return list<array<string, mixed>>
     */
    public function availablePromotionsData(Request $request, Cart $cart, ?int $appliedPromotionId): array
    {
        $user = $request->user();
        $subtotal = $cart->subtotal();

        return array_values(Promotion::query()
            ->active()
            ->with('products:id')
            ->orderBy('id')
            ->get()
            ->filter(fn (Promotion $promotion): bool => $promotion->canBeUsedByUser($user))
            ->map(fn (Promotion $promotion): array => [
                'id' => $promotion->id,
                'name' => $promotion->name,
                'description' => $promotion->description,
                'code' => $promotion->code,
                'discount_type' => $promotion->discount_type->value,
                'discount_value' => $promotion->discount_value,
                'minimum_order' => $promotion->minimum_order,
                'applies_to_all_products' => $promotion->applies_to_all_products,
                'is_eligible' => $promotion->meetsMinimumOrder($subtotal) && $promotion->targetsAnyOf($cart),
                'is_applied' => $promotion->id === $appliedPromotionId,
                'amount_needed' => $promotion->minimum_order?->subtract($subtotal)->clampToZero() ?? Money::zero(),
            ])
            ->all());
    }

    /**
     * @throws ValidationException
     */
    private function findPurchasableVariant(int $variantId): ProductVariant
    {
        return $this->purchasableVariants([$variantId])->first()
            ?? throw ValidationException::withMessages(['variant_id' => ['The selected product is unavailable or inactive.']]);
    }
}
