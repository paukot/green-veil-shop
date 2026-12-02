<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Session\Session;

/**
 * Tracks the guest orders placed in the current browser session.
 *
 * Without email verification an email address proves nothing, so a guest order is only
 * ever shown to, or claimed by, the session that placed it.
 */
class GuestOrderSession
{
    public const string SESSION_KEY = 'checkout.guest_order_ids';

    public function __construct(private Session $session) {}

    /** Remember a guest order as placed by this session. Orders that already belong to an account are ignored. */
    public function remember(Order $order): void
    {
        if ($order->user_id !== null) {
            return;
        }

        $publicIds = $this->publicIds();

        if (! in_array($order->public_id, $publicIds, true)) {
            $this->session->put(self::SESSION_KEY, [...$publicIds, $order->public_id]);
        }
    }

    /** Whether this session placed the given guest order. */
    public function placed(Order $order): bool
    {
        return $order->user_id === null && in_array($order->public_id, $this->publicIds(), true);
    }

    /**
     * Whether the visitor may see the order: its owner when signed in, or the session that placed it as a guest.
     */
    public function canView(Order $order, ?Authenticatable $user): bool
    {
        if ($order->user_id !== null) {
            return $user instanceof User && (int) $order->user_id === $user->id;
        }

        return $this->placed($order);
    }

    /**
     * Read and clear the remembered guest order IDs.
     *
     * @return list<string>
     */
    public function pull(): array
    {
        $publicIds = $this->publicIds();
        $this->session->forget(self::SESSION_KEY);

        return $publicIds;
    }

    /** @return list<string> */
    private function publicIds(): array
    {
        $publicIds = $this->session->get(self::SESSION_KEY, []);

        return is_array($publicIds) ? array_values(array_filter($publicIds, 'is_string')) : [];
    }
}
