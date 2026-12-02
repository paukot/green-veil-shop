<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\OrderItemResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderStatusTransitionResource;
use App\Http\Resources\PaymentOptionResource;
use App\Http\Resources\SimpleDeliveryOptionResource;
use App\Http\Resources\SimpleOrderResource;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\ReviewEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    const int DEFAULT_PAGINATION = 10;

    public function index(Request $request): Response
    {
        /** @var User $user Signed in: the route requires it. */
        $user = $request->user();

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->with(['items', 'deliveryOption', 'paymentOption'])
            ->latest('placed_at')
            ->paginate(self::DEFAULT_PAGINATION);

        return Inertia::render('Account/Orders', [
            'orders' => SimpleOrderResource::collection($orders)->additional(['total' => $orders->total()]),
        ]);
    }

    public function show(Order $order, ReviewEligibility $reviewEligibility): Response
    {
        Gate::authorize('view', $order);

        $order->loadMissing(['items.product', 'deliveryOption', 'paymentOption', 'transitions', 'refunds']);

        return Inertia::render('Account/Order', [
            'order' => OrderResource::make($order),
            'items' => OrderItemResource::collection($order->items),
            'deliveryOption' => $order->deliveryOption ? SimpleDeliveryOptionResource::make($order->deliveryOption) : null,
            'paymentOption' => $order->paymentOption ? PaymentOptionResource::make($order->paymentOption) : null,
            'timeline' => OrderStatusTransitionResource::collection($order->transitions),
            'refunds' => $order->refunds->map(fn (Refund $refund): array => [
                'id' => $refund->id,
                'credit_note_number' => $refund->credit_note_number,
                'amount' => $refund->amount,
                'created_at' => $refund->created_at?->toISOString(),
            ])->all(),
            // Keyed by product id; empty until the order is delivered.
            'reviewStates' => (object) $reviewEligibility->statesForOrder($order),
        ]);
    }
}
