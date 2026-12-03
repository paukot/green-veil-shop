<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\Checkout\ClaimGuestOrders;
use App\Models\User;
use App\Services\CartService;
use App\Services\FavouriteService;
use App\Services\GuestOrderSession;
use Illuminate\Http\Request;

final class MigrateGuestSessionData
{
    public function __construct(
        protected CartService $cartService,
        protected FavouriteService $favouriteService,
        protected ClaimGuestOrders $claimGuestOrders,
        protected GuestOrderSession $guestOrderSession,
    ) {}

    /**
     * Migrate guest shopping cart and favourites into the authenticated customer account.
     *
     * @param  array<mixed>  $guestCart
     * @param  array<mixed>  $guestFavourites
     */
    public function execute(User $user, array $guestCart, array $guestFavourites, Request $request): void
    {
        $this->cartService->mergeGuestCart($guestCart, $user);
        $this->favouriteService->mergeGuestFavourites($guestFavourites, $user);
        $this->claimGuestOrders->execute($user, $this->guestOrderSession->pull());

        $request->session()->forget(['cart', 'favourites']);
    }
}
