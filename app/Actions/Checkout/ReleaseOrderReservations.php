<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class ReleaseOrderReservations
{
    /**
     * Return an order's reserved stock and promotion usage exactly once.
     *
     * Every path that abandons an order (gateway failure, failed or expired payment,
     * stale sweep, refund, admin cancellation) calls this, often more than one of them
     * for the same order, so the release is recorded on the order and repeated calls are no-ops.
     *
     * @return bool Whether this call released the reservations.
     */
    public function execute(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $lockedOrder || $lockedOrder->reservations_released_at !== null) {
                return false;
            }

            $this->restock($lockedOrder);

            if ($lockedOrder->promotion_id !== null) {
                Promotion::query()
                    ->whereKey($lockedOrder->promotion_id)
                    ->where('times_used', '>', 0)
                    ->decrement('times_used');
            }

            $lockedOrder->update(['reservations_released_at' => now()]);

            return true;
        });
    }

    private function restock(Order $order): void
    {
        /** @var array<int, int> $quantitiesByVariant */
        $quantitiesByVariant = $order->items()
            ->whereNotNull('product_variant_id')
            ->get(['product_variant_id', 'quantity'])
            ->groupBy('product_variant_id')
            ->map(fn (Collection $items): int => (int) $items->sum('quantity'))
            ->all();

        if ($quantitiesByVariant === []) {
            return;
        }

        // Same ID order as PlaceOrder, so a release and a checkout never deadlock.
        $variants = ProductVariant::withTrashed()
            ->whereKey(array_keys($quantitiesByVariant))
            ->where('track_inventory', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($variants as $variant) {
            $variant->increment('stock_quantity', $quantitiesByVariant[$variant->id]);
        }
    }
}
