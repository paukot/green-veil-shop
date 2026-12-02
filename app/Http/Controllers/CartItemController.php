<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartItemController extends Controller
{
    public function __construct(
        protected CartService $cartService
    ) {}

    public function store(StoreCartItemRequest $request): RedirectResponse
    {
        $variantId = (int) $request->validated('variant_id');
        $quantity = (int) ($request->validated('quantity') ?? 1);

        $this->cartService->addItem($request, $variantId, $quantity);

        return back()->with('success', 'Product added to your bag.');
    }

    public function update(UpdateCartItemRequest $request, int $variant): RedirectResponse
    {
        $quantity = (int) $request->validated('quantity');

        $this->cartService->updateItem($request, $variant, $quantity);

        return back()->with('success', 'Bag updated.');
    }

    public function destroy(Request $request, int $variant): RedirectResponse
    {
        $this->cartService->removeItem($request, $variant);

        return back()->with('success', 'Item removed from your bag.');
    }
}
