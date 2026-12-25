<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Puts the public demo back to its seed data: every order, account, review and setting a
 * visitor changed is gone the next morning.
 *
 * It empties the tables and seeds them again rather than running migrate:fresh, which
 * production forbids (DB::prohibitDestructiveCommands). The schema stays as it is.
 */
class DemoResetCommand extends Command
{
    /**
     * Tables the reset leaves alone: the migration log, the countries (filled by their
     * migration, not by a seeder, and read-only to the demo admin), the cache tables that
     * hold the scheduler's overlap lock for this very command, and Pulse's metrics, so
     * the dashboard keeps its history (Pulse trims it after seven days itself).
     */
    private const array KEPT_TABLES = [
        'migrations', 'countries', 'cache', 'cache_locks',
        'pulse_values', 'pulse_entries', 'pulse_aggregates',
    ];

    protected $signature = 'app:demo-reset
                            {--seeder='.DatabaseSeeder::class.' : Seeder class to run after the tables are emptied}';

    protected $description = 'Reset the demo shop to its seed data (only while demo mode is on)';

    public function handle(): int
    {
        if (! config('demo.enabled')) {
            $this->components->error('Demo mode is off (APP_DEMO_MODE), so the data is left untouched.');

            return self::FAILURE;
        }

        // Visitors see the maintenance page for the minute or so this takes, not half-empty pages.
        $this->callSilently('down', ['--retry' => 60]);

        try {
            $this->emptyTables();

            $this->call('db:seed', ['--class' => (string) $this->option('seeder'), '--force' => true]);

            Cache::flush();
        } catch (Throwable $e) {
            report($e);
            $this->components->error('Demo reset failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $this->callSilently('up');
        }

        $this->components->info('The demo shop is back to its seed data.');

        return self::SUCCESS;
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
