<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Cart\ApplyPromotionRequest;
use App\Http\Requests\Cart\SyncCartRequest;
use App\Http\Resources\CartResource;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cartService
    ) {}

    public function index(Request $request): Response
    {
        $overview = CartResource::make($this->cartService->overview($request))->resolve($request);

        return Inertia::render('Cart/Index', [
            'items' => $overview['items'],
            'summary' => $overview['summary'],
            'appliedPromotion' => $overview['applied_promotion'],
            'availablePromotions' => $overview['available_promotions'],
            'deliveryOptions' => $overview['delivery_options'],
        ]);
    }

    public function sync(SyncCartRequest $request): JsonResponse
    {
        return response()->json(CartResource::make($this->cartService->sync($request, $request->cartItems()))->resolve($request));
    }

    public function applyPromotion(ApplyPromotionRequest $request): JsonResponse
    {
        return response()->json($this->cartService->applyPromotion(
            $request,
            $request->promotionCode(),
            $request->promotionId(),
        ));
    }

    public function removePromotion(Request $request): JsonResponse
    {
        return response()->json([
            'applied_promotion' => null,
            'available_promotions' => $this->cartService->removePromotion($request),
            'message' => 'Promotion removed from shopping bag.',
        ]);
    }
}
