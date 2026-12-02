<?php

declare(strict_types=1);

use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\GuestOrderSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        config()->set('inertia.ssr.enabled', false);
        Http::preventStrayRequests();
    })
    ->in('Feature', 'Browser');

// Browser tests load the built assets (npm run build), never a running Vite dev server: the
// browser may not be able to reach it, and CI has none.
pest()->beforeEach(fn () => Vite::useHotFile(storage_path('framework/browser-tests.hot')))
    ->in('Browser');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
|
| Global helpers to reduce boilerplate across feature and unit tests.
|
*/

function actingAsCustomer(?User $user = null): TestCase
{
    $user ??= User::factory()->create();

    return test()->actingAs($user, 'web');
}

function actingAsAdmin(?AdminUser $admin = null): TestCase
{
    $admin ??= AdminUser::factory()->superAdmin()->create();

    return test()->actingAs($admin, 'admin');
}

/**
 * Session data marking the given guest orders as placed by the current browser session.
 *
 * @return array<string, list<string>>
 */
function guestOrderSession(Order ...$orders): array
{
    return [GuestOrderSession::SESSION_KEY => array_values(array_map(fn (Order $order): string => $order->public_id, $orders))];
}

/**
 * The variant a product's factory created for it, i.e. what a shopper buys by default.
 */
function defaultVariant(Product $product): ProductVariant
{
    return $product->variants()->where('is_default', true)->firstOrFail();
}
