<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Checkout\ReleaseOrderReservations;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cache\StorefrontCache;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoActivitySeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Clears away what visitors did on the public demo, so the next ones can buy again.
 *
 * Visitors cannot change the catalogue, settings or staff (the demo admin only moves orders
 * along), so the nightly run leaves those alone. It gives back the stock and promotion uses
 * that orders took, then replaces the accounts, orders and reviews with fresh sample ones.
 *
 * `--full` rebuilds everything, which is needed once after the seeded catalogue itself changes.
 * It empties the tables rather than running migrate:fresh, which production forbids
 * (DB::prohibitDestructiveCommands).
 */
class DemoResetCommand extends Command
{
    /** What visitors create, directly or by ordering. Rows that refer to others come first. */
    private const array VISITOR_TABLES = [
        'reviews', 'refunds', 'payments', 'stripe_events', 'order_status_transitions', 'order_items', 'orders',
        'cart_items', 'favourites', 'customer_addresses', 'notifications', 'password_reset_tokens', 'users',
        'document_sequences',
    ];

    /**
     * Tables a full reset leaves alone: the migration log, the countries (filled by their
     * migration, not by a seeder, and read-only to the demo admin), the cache tables that
     * hold the scheduler's overlap lock for this very command, and Pulse's metrics, so
     * the dashboard keeps its history (Pulse trims it after seven days itself).
     */
    private const array KEPT_TABLES = [
        'migrations', 'countries', 'cache', 'cache_locks',
        'pulse_values', 'pulse_entries', 'pulse_aggregates',
    ];

    protected $signature = 'app:demo-reset
                            {--full : Empty every table and seed the whole shop again, catalogue included}
                            {--seeder='.DatabaseSeeder::class.' : Seeder class a full reset runs}';

    protected $description = 'Undo what visitors did in the demo shop (only while demo mode is on)';

    public function handle(ReleaseOrderReservations $releaseOrderReservations): int
    {
        if (! config('demo.enabled')) {
            $this->components->error('Demo mode is off (APP_DEMO_MODE), so the data is left untouched.');

            return self::FAILURE;
        }

        try {
            if ($this->option('full')) {
                $this->rebuildShop();
            } else {
                $this->clearVisitorActivity($releaseOrderReservations);
            }
        } catch (Throwable $e) {
            report($e);
            $this->components->error('Demo reset failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->components->info($this->option('full')
            ? 'The demo shop is back to its seed data.'
            : 'Visitor activity is cleared and its stock is back on sale.');

        return self::SUCCESS;
    }

    /** One short transaction: the shop stays open, and a failure leaves everything as it was. */
    private function clearVisitorActivity(ReleaseOrderReservations $releaseOrderReservations): void
    {
        DB::transaction(function () use ($releaseOrderReservations): void {
            Order::query()
                ->whereNull('reservations_released_at')
                ->eachById(function (Order $order) use ($releaseOrderReservations): void {
                    $releaseOrderReservations->execute($order);
                });

            // Deleted, not truncated: TRUNCATE would commit the transaction, and it restarts the
            // IDs, so a visitor still signed in could end up inside someone else's new account.
            foreach (self::VISITOR_TABLES as $table) {
                DB::table($table)->delete();
            }

            // The seeder works out the ratings of the products it reviews; the rest have none.
            Product::withTrashed()
                ->where('rating_count', '>', 0)
                ->toBase()
                ->update(['rating_count' => 0, 'rating_avg' => null]);

            $this->call('db:seed', ['--class' => DemoActivitySeeder::class, '--force' => true]);
        });

        StorefrontCache::flush();
    }

    private function rebuildShop(): void
    {
        // Visitors see the maintenance page for the minute or so this takes, not half-empty pages.
        $this->callSilently('down', ['--retry' => 60]);

        try {
            $this->emptyTables();

            $this->call('db:seed', ['--class' => (string) $this->option('seeder'), '--force' => true]);

            Cache::flush();
        } finally {
            $this->callSilently('up');
        }
    }

    private function emptyTables(): void
    {
        $tables = collect(Schema::getTableListing(Schema::getCurrentSchemaListing(), schemaQualified: false))
            ->reject(fn (string $table): bool => in_array($table, self::KEPT_TABLES, true))
            ->values();

        Schema::withoutForeignKeyConstraints(function () use ($tables): void {
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
        });

        $this->components->info("Emptied {$tables->count()} tables.");
    }
}
