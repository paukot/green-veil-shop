<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Country;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Services\Cart\Cart;
use App\Services\Cart\CartLine;
use App\Services\CartService;
use App\Services\Tax\TaxBreakdown;
use App\Services\Tax\TaxCalculator;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PlaceOrder
{
    public function __construct(
        protected CartService $cartService,
        protected TransitionOrder $transitionOrder,
        protected TaxCalculator $taxCalculator,
    ) {}

    /**
     * Create an order from the current cart with stock reservation and price snapshots.
     *
     * @throws ValidationException|\Throwable
     */
    public function execute(Request $request, CheckoutData $data): Order
    {
        return DB::transaction(function () use ($request, $data): Order {
            $quantities = $this->cartService->storage($request)->quantities();

            if ($quantities === []) {
                throw ValidationException::withMessages([
                    'cart' => ['Your shopping bag is empty. Please add items before placing an order.'],
                ]);
            }

            $deliveryOption = $this->activeOption(DeliveryOption::class, $data->deliveryOptionId, 'delivery_option_id', 'delivery');
            $paymentOption = $this->activeOption(PaymentOption::class, $data->paymentOptionId, 'payment_option_id', 'payment');

            $cart = $this->lockCart($quantities);
            $subtotal = $cart->subtotal();
            [$discount, $promotion] = $this->claimPromotion($request, $data, $cart);
            $shipping = $deliveryOption->costFor($subtotal);

            $shippingCountry = strtoupper((string) ($data->shippingAddress['country'] ?? config('shop.home_country')));
            $tax = $this->taxCalculator->forCart($cart, $promotion, $discount, $shipping, Country::vatRateFor($shippingCountry));

            $this->reserveStock($cart);

            $order = Order::create([
                'user_id' => $data->user?->id,
                'delivery_option_id' => $deliveryOption->id,
                'payment_option_id' => $paymentOption->id,
                'promotion_id' => $promotion?->id,
                'status' => OrderStatus::PendingPayment,
                'payment_status' => PaymentStatus::Unpaid,
                'subtotal_cents' => $subtotal->cents,
                'discount_cents' => $discount->cents,
                'shipping_cents' => $shipping->cents,
                'tax_cents' => $tax->total->cents,
                'shipping_tax_cents' => $tax->shippingTax->cents,
                'tax_rate_bps' => $tax->rateBps,
                'total_cents' => $subtotal->subtract($discount)->add($shipping)->clampToZero()->cents,
                'currency' => $subtotal->currency,
                'customer_name' => $data->customerName,
                'customer_email' => $data->customerEmail,
                'customer_phone' => $data->customerPhone,
                'shipping_address' => $data->shippingAddress,
                'shipping_country' => $shippingCountry,
                'billing_address' => $data->billingAddress,
                'notes' => $data->notes,
                'placed_at' => now(),
            ]);

            $this->snapshotLines($order, $cart, $tax);
            $this->saveAddressToProfile($data);

            if ($request->hasSession()) {
                $request->session()->forget(CartService::PROMOTION_SESSION_KEY);
            }

            $this->transitionOrder->recordPlacement($order, $data->user);

            return $order;
        });
    }

    /**
     * The chosen delivery or payment option, if the shop still offers it.
     *
     * @template TOption of DeliveryOption|PaymentOption
     *
     * @param  class-string<TOption>  $model
     * @return TOption
     *
     * @throws ValidationException
     */
    private function activeOption(string $model, int $id, string $field, string $kind): DeliveryOption|PaymentOption
    {
        /** @var TOption|null $option */
        $option = $model::query()->whereKey($id)->where('is_active', true)->first();

        return $option ?? throw ValidationException::withMessages([
            $field => ["The selected {$kind} option is unavailable."],
        ]);
    }

    /** Take the bought quantities out of stock; the rows are already locked by lockCart(). */
    private function reserveStock(Cart $cart): void
    {
        foreach ($cart->lines as $line) {
            if ($line->variant->track_inventory) {
                $line->variant->decrement('stock_quantity', $line->quantity);
            }
        }
    }

    /**
     * Copy each line onto the order as it is now: names, SKU, prices and its share of the
     * discount and VAT, so the order reads the same after the catalogue changes.
     */
    private function snapshotLines(Order $order, Cart $cart, TaxBreakdown $tax): void
    {
        $order->items()->createMany(array_map(fn (CartLine $line): array => [
            'product_id' => $line->variant->product_id,
            'product_variant_id' => $line->variant->id,
            'product_name' => $line->product()->name,
            'variant_name' => $line->variant->name,
            'sku' => $line->variant->sku,
            'product_image' => $line->variant->image ?? $line->product()->main_image,
            'unit_price_cents' => $line->variant->price_cents,
            'quantity' => $line->quantity,
            'line_total_cents' => $line->lineTotal()->cents,
            'discount_cents' => $tax->discountFor($line->variant->id)->cents,
            'tax_rate_bps' => $tax->rateBps,
            'tax_cents' => $tax->taxFor($line->variant->id)->cents,
        ], $cart->lines));
    }

    /** Keep a new delivery address on the customer's account when they asked to. */
    private function saveAddressToProfile(CheckoutData $data): void
    {
        if (! $data->saveAddressToProfile || ! $data->user || ! $data->user->canAddAddress()) {
            return;
        }

        $data->user->addresses()->create([
            'label' => $data->addressLabel ?: 'Home',
            'recipient_name' => $data->customerName,
            'phone' => $data->customerPhone,
            'line1' => (string) ($data->shippingAddress['line1'] ?? ''),
            'line2' => $data->shippingAddress['line2'] ?? null,
            'city' => (string) ($data->shippingAddress['city'] ?? ''),
            'postal_code' => (string) ($data->shippingAddress['postal_code'] ?? ''),
            'country' => strtoupper((string) ($data->shippingAddress['country'] ?? config('shop.home_country'))),
            'is_default' => false,
        ]);
    }

    /**
     * Lock every variant in the bag and price the bag from the locked rows.
     *
     * One query, in ID order: releasing stock locks in the same order, so two checkouts with
     * overlapping bags queue up instead of deadlocking.
     *
     * @param  array<int, int>  $quantities  Quantity keyed by product variant ID.
     *
     * @throws ValidationException
     */
    private function lockCart(array $quantities): Cart
    {
        $variants = $this->cartService->purchasableVariants(array_keys($quantities))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($variants->count() !== count($quantities)) {
            throw ValidationException::withMessages([
                'cart' => ['One or more products in your shopping bag are no longer available.'],
            ]);
        }

        $lines = [];

        foreach ($quantities as $variantId => $quantity) {
            /** @var ProductVariant $variant */
            $variant = $variants->get($variantId);
            $available = $variant->availableQuantity();
            $name = $variant->product->name ?? $variant->name;

            if ($available !== null && $available < $quantity) {
                throw ValidationException::withMessages([
                    'cart' => [$available > 0
                        ? "Insufficient stock for '{$name}'. Only {$available} unit(s) remaining."
                        : "'{$name}' is now out of stock."],
                ]);
            }

            $lines[] = new CartLine($variant, $quantity);
        }

        return new Cart($lines);
    }

    /**
     * Resolve the bag's promotion the way the cart page did and count one use of it.
     *
     * Any change to the discount stops the order, so nobody is charged more than they saw.
     *
     * @return array{0: Money, 1: Promotion|null}
     *
     * @throws ValidationException
     */
    private function claimPromotion(Request $request, CheckoutData $data, Cart $cart): array
    {
        $resolution = $this->cartService->resolvePromotion($request, $cart, $data->customerEmail);

        if ($resolution->rejection !== null) {
            throw ValidationException::withMessages(['promotion' => [$resolution->rejection]]);
        }

        if ($resolution->applied === null) {
            return [Money::zero(), null];
        }

        $resolvedPromotion = $resolution->applied->promotion;

        // Re-read under lock so concurrent orders cannot push usage past the limit.
        /** @var Promotion|null $lockedPromotion */
        $lockedPromotion = Promotion::query()->whereKey($resolvedPromotion->id)->lockForUpdate()->first();

        if (! $lockedPromotion || ! $lockedPromotion->canBeUsedByUser($data->user, $data->customerEmail)) {
            if ($request->hasSession()) {
                $request->session()->forget(CartService::PROMOTION_SESSION_KEY);
            }

            throw ValidationException::withMessages([
                'promotion' => ['Promotion "'.$resolvedPromotion->name.'" has just reached its usage limit and was removed. Please review your new total.'],
            ]);
        }

        $lockedPromotion->increment('times_used');

        return [$resolution->applied->discount, $lockedPromotion];
    }
}
