<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class OrderItemSeeder extends Seeder
{
    /**
     * Line items are generated directly in OrderSeeder to maintain accurate calculated totals,
     * promotions, delivery charges, and payment amounts.
     */
    public function run(): void
    {
        $ordersWithoutItems = Order::query()->whereDoesntHave('items')->get();
        if ($ordersWithoutItems->isEmpty()) {
            return;
        }

        $variant = ProductVariant::query()->with('product')->first();
        if (! $variant) {
            return;
        }

        foreach ($ordersWithoutItems as $order) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name ?? $variant->name,
                'variant_name' => $variant->name,
                'sku' => $variant->sku,
                'product_image' => $variant->product?->main_image,
                'unit_price_cents' => $variant->price_cents,
                'quantity' => 1,
                'line_total_cents' => $variant->price_cents,
            ]);
        }
    }
}
