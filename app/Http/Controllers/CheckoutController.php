<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Checkout\MarkOrderPaymentFailed;
use App\Actions\Checkout\PlaceOrder;
use App\Actions\Checkout\RecordPaymentSession;
use App\Enums\PaymentDriver;
use App\Http\Requests\Checkout\CheckoutRequest;
use App\Http\Resources\CartResource;
use App\Http\Resources\CustomerAddressResource;
use App\Http\Resources\PaymentOptionResource;
use App\Models\Country;
use App\Models\CustomerAddress;
use App\Models\PaymentOption;
use App\Models\User;
use App\Payments\PaymentManager;
use App\Services\CartService;
use App\Services\GuestOrderSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $overview = CartResource::make($this->cartService->overview($request))->resolve($request);

        if ($overview['items'] === []) {
            return redirect()->route('cart.index')->with('info', 'Your shopping bag is empty.');
        }

        $paymentOptions = PaymentOption::getActiveOptions();

        $user = $request->user();

        return Inertia::render('Checkout/Index', [
            'items' => $overview['items'],
            'summary' => $overview['summary'],
            'appliedPromotion' => $overview['applied_promotion'],
            'availablePromotions' => $overview['available_promotions'],
            'deliveryOptions' => $overview['delivery_options'],
            'paymentOptions' => PaymentOptionResource::collection($paymentOptions),
            'countries' => Country::getShippingOptions(),
            'vat' => fn (): array => $this->cartService->vatByCountry(
                $request,
                array_column(Country::getShippingOptions(), 'value'),
            ),
            'customer' => $user instanceof User ? [
                'name' => $user->name,
                'email' => $user->email,
            ] : null,
            'savedAddresses' => $user instanceof User
                ? CustomerAddressResource::collection($user->addresses)->resolve()
                : [],
            'canSaveAddress' => $user instanceof User ? $user->canAddAddress() : false,
            'maxAddresses' => CustomerAddress::MAX_PER_USER,
        ]);
    }

    public function store(
        CheckoutRequest $request,
        PlaceOrder $placeOrder,
        PaymentManager $paymentManager,
        MarkOrderPaymentFailed $markOrderPaymentFailed,
        RecordPaymentSession $recordPaymentSession,
        GuestOrderSession $guestOrderSession,
    ): SymfonyResponse {
        $checkoutData = $request->toCheckoutData();
        $order = $placeOrder->execute($request, $checkoutData);
        $guestOrderSession->remember($order);

        $driver = $order->paymentDriver();
        $gateway = $paymentManager->gateway($driver);
        $result = $gateway->createCheckout($order);

        if (! $result->successful) {
            $markOrderPaymentFailed->execute($order, $result->errorMessage ?? 'The payment provider could not start the checkout.');

            if ($order->promotion_id !== null) {
                $request->session()->put(CartService::PROMOTION_SESSION_KEY, $order->promotion_id);
            }

            return back()->withErrors([
                'payment' => $result->errorMessage ?? 'Unable to process checkout. Please try again.',
            ]);
        }

        $this->cartService->clear($request);

        if ($driver === PaymentDriver::Stripe && $result->redirectUrl) {
            $recordPaymentSession->execute($order, $driver, $result->sessionId);

            return Inertia::location($result->redirectUrl);
        }

        return to_route('checkout.success', ['order' => $order->public_id]);
    }
}
