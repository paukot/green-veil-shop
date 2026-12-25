<?php

declare(strict_types=1);

use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\GuestOrderSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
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

/** A browser test selector for the button with exactly this accessible name. */
function buttonNamed(string $name): string
{
    return sprintf('internal:role=button[name="%s"s]', $name);
}

/**
 * The field whose label starts with the given text: required fields end their label with an
 * aria-hidden "*", which label matching still reads.
 */
function fieldLabelled(string $label): string
{
    return sprintf('internal:label=/^%s(?:\s*\*)?$/', preg_quote($label, '/'));
}

/**
 * Commit what the test has written so far, for MySQL behaviour that only shows on committed
 * rows: FULLTEXT indexes skip uncommitted ones, and TRUNCATE commits on its own. Those rows
 * outlive RefreshDatabase's rollback, so the next test migrates a fresh database.
 */
function commitDatabaseWrites(): void
{
    RefreshDatabaseState::$migrated = false;

    $connection = DB::connection();

    while ($connection->transactionLevel() > 0) {
        $connection->commit();
    }

    // RefreshDatabase rolls back once the test ends, so leave it a transaction to roll back.
    $connection->beginTransaction();
}
