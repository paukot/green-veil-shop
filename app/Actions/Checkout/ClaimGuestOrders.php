<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Models\Order;
use App\Models\User;

final class ClaimGuestOrders
{
    /**
     * Attach guest orders placed in the current session to the user who just signed in.
     *
     * Orders are matched by the public IDs this session remembered at checkout, never by email:
     * this demo does not verify addresses, so anyone could register with someone else's email.
     *
     * @param  list<string>  $publicIds
     */
    public function execute(User $user, array $publicIds): int
    {
        if ($publicIds === []) {
            return 0;
        }

        return Order::query()
            ->whereNull('user_id')
            ->whereIn('public_id', $publicIds)
            ->update(['user_id' => $user->id]);
    }
}
