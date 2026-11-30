<?php

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CartItem;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public function __construct(
        protected CartService $cartService,
    ) {}

    /**
     * Create an order from the current cart with stock reservation and price snapshots.
     *
     * @throws ValidationException|\Throwable
     */
    public function execute(Request $request, CheckoutData $data): Order
    {
        return DB::transaction(function () use ($request, $data): Order {
            // Check raw cart to verify no inactive or non-existent products are being ordered
            $rawCart = $this->getRawCart($request);

            if (empty($rawCart)) {
                throw ValidationException::withMessages([
                    'cart' => ['Your shopping bag is empty. Please add items before placing an order.'],
                ]);
            }

            $rawProductIds = collect($rawCart)
                ->map(fn (mixed $entry, int|string $key): int => is_array($entry)
                    ? (int) ($entry['product_id'] ?? $entry['id'] ?? $key)
                    : (int) $key)
                ->unique()
                ->values();

            $availableCount = Product::query()
                ->whereKey($rawProductIds)
                ->where('is_active', true)
                ->count();

            if ($availableCount !== $rawProductIds->count()) {
                throw ValidationException::withMessages([
                    'cart' => ['One or more products in your shopping bag are no longer available.'],
                ]);
            }

            $cartItems = $this->cartService->getItems($request);

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Your shopping bag is empty. Please add items before placing an order.'],
                ]);
            }

            // Validate delivery option
            $deliveryOption = DeliveryOption::query()
                ->where('id', $data->deliveryOptionId)
                ->where('is_active', true)
                ->first();

            if (! $deliveryOption) {
                throw ValidationException::withMessages([
                    'delivery_option_id' => ['The selected delivery option is unavailable.'],
                ]);
            }

            // Validate payment option
            $paymentOption = PaymentOption::query()
                ->where('id', $data->paymentOptionId)
                ->where('is_active', true)
                ->first();

            if (! $paymentOption) {
                throw ValidationException::withMessages([
                    'payment_option_id' => ['The selected payment option is unavailable.'],
                ]);
            }

            $subtotal = 0.00;
            $orderItemsData = [];

            // Lock every product in one query, in ID order. Releasing stock locks in the same
            // order, so two checkouts with overlapping bags queue up instead of deadlocking.
            $lockedProducts = Product::query()
                ->whereKey($cartItems->pluck('product_id')->map(fn (mixed $id): int => (int) $id)->unique()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Verify each product is active and in stock, then reserve it
            foreach ($cartItems as $cartItem) {
                $productId = (int) $cartItem->product_id;
                $quantity = (int) $cartItem->quantity;

                /** @var Product|null $product */
                $product = $lockedProducts->get($productId);

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => ['A product in your shopping bag is no longer available.'],
                    ]);
                }

                if ($product->track_inventory) {
                    if ($product->stock_quantity < $quantity) {
                        $available = max(0, $product->stock_quantity);
                        $msg = $available > 0
                            ? "Insufficient stock for '{$product->name}'. Only {$available} unit(s) remaining."
                            : "'{$product->name}' is now out of stock.";

                        throw ValidationException::withMessages([
                            'cart' => [$msg],
                        ]);
                    }

                    // Reserve stock immediately for order
                    $product->decrement('stock_quantity', $quantity);
                }

                $unitPrice = (float) $product->price;
                $lineSubtotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineSubtotal;

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'product_image' => $product->main_image,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $subtotal = round($subtotal, 2);

            // Same resolution as the cart page, so the charged total matches what the shopper saw.
            $discountAmount = 0.00;
            $promotionId = null;

            // Any change to the discount stops the order, so nobody is charged more than they saw.
            $promotionWarnings = [];
            $resolvedPromotion = $this->cartService->resolvePromotion(
                $request,
                $cartItems,
                $subtotal,
                $promotionWarnings,
                $data->customerEmail,
            );

            if ($promotionWarnings !== []) {
                throw ValidationException::withMessages(['promotion' => $promotionWarnings]);
            }

            if ($resolvedPromotion !== null) {
                // Re-read under lock so concurrent orders cannot push usage past the limit.
                /** @var Promotion|null $lockedPromotion */
                $lockedPromotion = Promotion::query()
                    ->whereKey($resolvedPromotion['promotion']->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedPromotion || ! $lockedPromotion->canBeUsedByUser($data->user, $data->customerEmail)) {
                    if ($request->hasSession()) {
                        $request->session()->forget('applied_promotion_id');
                    }

                    throw ValidationException::withMessages([
                        'promotion' => ['Promotion "'.$resolvedPromotion['promotion']->name.'" has just reached its usage limit and was removed. Please review your new total.'],
                    ]);
                }

                $discountAmount = $resolvedPromotion['discount'];
                $promotionId = $lockedPromotion->id;
                $lockedPromotion->increment('times_used');
            }

            // Compute delivery amount
            $deliveryAmount = (float) $deliveryOption->price;
            if ($deliveryOption->free_threshold !== null && $subtotal >= (float) $deliveryOption->free_threshold) {
                $deliveryAmount = 0.00;
            }

            $total = max(0.00, round($subtotal - $discountAmount + $deliveryAmount, 2));

            // Create Order
            $order = Order::create([
                'user_id' => $data->user?->id,
                'delivery_option_id' => $deliveryOption->id,
                'payment_option_id' => $paymentOption->id,
                'promotion_id' => $promotionId,
                'status' => OrderStatus::PendingPayment,
                'payment_status' => PaymentStatus::Unpaid,
                'subtotal' => $subtotal,
                'delivery_amount' => $deliveryAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => 0.00,
                'total' => $total,
                'currency' => 'EUR',
                'customer_name' => $data->customerName,
                'customer_email' => $data->customerEmail,
                'customer_phone' => $data->customerPhone,
                'shipping_address' => $data->shippingAddress,
                'billing_address' => $data->billingAddress,
                'notes' => $data->notes,
                'placed_at' => now(),
            ]);

            // Save Order Items snapshots
            foreach ($orderItemsData as $itemData) {
                $itemData['order_id'] = $order->id;
                OrderItem::create($itemData);
            }

            // Optionally save shipping address to customer profile
            if ($data->saveAddressToProfile && $data->user && $data->user->canAddAddress()) {
                $data->user->addresses()->create([
                    'label' => $data->addressLabel ?: 'Home',
                    'recipient_name' => $data->customerName,
                    'phone' => $data->customerPhone,
                    'line1' => (string) ($data->shippingAddress['line1'] ?? ''),
                    'line2' => $data->shippingAddress['line2'] ?? null,
                    'city' => (string) ($data->shippingAddress['city'] ?? ''),
                    'postal_code' => (string) ($data->shippingAddress['postal_code'] ?? ''),
                    'country' => strtoupper((string) ($data->shippingAddress['country'] ?? 'IE')),
                    'is_default' => false,
                ]);
            }

            if ($request->hasSession()) {
                $request->session()->forget('applied_promotion_id');
            }

            return $order;
        });
    }

    /**
     * @return array<array-key, mixed>
     */
    private function getRawCart(Request $request): array
    {
        if ($user = $request->user()) {
            return CartItem::where('user_id', $user->id)
                ->pluck('quantity', 'product_id')
                ->all();
        }

        if ($request->hasSession()) {
            return $request->session()->get('cart', []);
        }

        return [];
    }
}
