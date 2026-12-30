<?php

declare(strict_types=1);

use App\Models\StripeEvent;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Schedule;

// Release stock held by unpaid orders. A slow run must not overlap the next one.
Schedule::command('orders:sweep-stale')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();

// Housekeeping: handled Stripe events, failed jobs and read notifications older than they are useful.
Schedule::command('model:prune', ['--model' => [StripeEvent::class]])->daily()->onOneServer();
Schedule::command('queue:prune-failed', ['--hours' => 24 * 14])->daily()->onOneServer();
Schedule::call(fn () => DatabaseNotification::query()
    ->whereNotNull('read_at')
    ->where('read_at', '<', now()->subDays(90))
    ->delete())
    ->name('notifications:prune-read')
    ->daily()
    ->onOneServer();

// Pulse's Servers card: one CPU, memory and disk snapshot a minute, instead of a pulse:check daemon.
Schedule::command('pulse:check --once')
    ->everyMinute()
    ->when(fn (): bool => (bool) config('pulse.enabled'))
    ->onOneServer();

// Portfolio demo: clear what visitors did and restock, every night (config/demo.php).
Schedule::command('app:demo-reset')
    ->dailyAt((string) config('demo.reset_at'))
    ->when(fn (): bool => config('demo.enabled') && config('demo.reset_enabled'))
    ->withoutOverlapping()
    ->onOneServer();
