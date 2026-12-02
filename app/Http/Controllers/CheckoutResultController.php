<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Checkout\ReconcileStripeCheckoutSession;
use App\Actions\Checkout\RecordPaymentSession;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderStatusTransitionResource;
use App\Models\Order;
use App\Payments\PaymentManager;
use App\Services\CartService;
use App\Services\GuestOrderSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckoutResultController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected ReconcileStripeCheckoutSession $reconcileStripeSession,
        protected RecordPaymentSession $recordPaymentSession,
        protected GuestOrderSession $guestOrderSession,
    ) {}

    public function success(Request $request): Response|RedirectResponse
    {
        $publicId = $request->string('order')->value();
        if (empty($publicId)) {
            return to_route('home');
        }

        $order = Order::query()
            ->where('public_id', $publicId)
            ->with(['items.product:id,slug', 'deliveryOption', 'paymentOption'])
            ->first();

        if (! $order) {
            return to_route('home');
        }

        abort_unless($this->guestOrderSession->canView($order, $request->user()), 403);

        $this->reconcileStripeSession->execute($order);
        $this->cartService->clear($request);

        return Inertia::render('Checkout/Success', [
            'order' => OrderResource::make($order),
            'timeline' => fn () => OrderStatusTransitionResource::collection($order->transitions()->get()),
        ]);
    }

    public function cancel(Request $request): Response|RedirectResponse
    {
        $publicId = $request->string('order')->value();
        if (empty($publicId)) {
            return to_route('cart.index');
        }

        $order = Order::query()->where('public_id', $publicId)->first();
        if (! $order) {
            return to_route('cart.index');
        }

        abort_unless($this->guestOrderSession->canView($order, $request->user()), 403);

        return Inertia::render('Checkout/Cancel', [
            'order' => [
                'public_id' => $order->public_id,
                'number' => $order->number,
                'total' => $order->total,
                'currency' => $order->currency,
            ],
        ]);
    }

    public function retry(
        Request $request,
        Order $order,
        PaymentManager $paymentManager
    ): SymfonyResponse {
        abort_unless($this->guestOrderSession->canView($order, $request->user()), 403);

        // An order whose stock was already given back cannot be paid for again.
        $isRetryable = $order->status === OrderStatus::PendingPayment
            && in_array($order->payment_status, [PaymentStatus::Unpaid, PaymentStatus::Failed], true)
            && $order->reservations_released_at === null;

        if (! $isRetryable) {
            return to_route('checkout.show')->withErrors([
                'payment' => 'This order is not eligible for payment retry.',
            ]);
        }

        $driver = $order->paymentDriver();
        $gateway = $paymentManager->gateway($driver);
        $result = $gateway->createCheckout($order);

        if (! $result->successful) {
            return to_route('checkout.cancel', ['order' => $order->public_id])->withErrors([
                'payment' => $result->errorMessage ?? 'Unable to create payment session.',
            ]);
        }

        $this->recordPaymentSession->execute($order, $driver, $result->sessionId);

        if ($result->redirectUrl) {
            return Inertia::location($result->redirectUrl);
        }

        return to_route('checkout.success', ['order' => $order->public_id]);
    }
}
