<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Str;

/**
 * Makes `/up` answer for the services the shop cannot work without, not only for PHP booting:
 * the database, the cache store and the queue connection (Redis for both in Docker). Any
 * exception here turns the health response into a 500, which the container healthcheck and
 * the post-deploy smoke test both read.
 */
class CheckDependenciesHealth
{
    public function __construct(
        protected DatabaseManager $database,
        protected Cache $cache,
        protected QueueFactory $queue,
    ) {}

    public function handle(DiagnosingHealth $event): void
    {
        $this->database->connection()->select('select 1');

        $key = 'health:'.Str::random(8);
        $this->cache->put($key, true, 10);
        $this->cache->forget($key);

        // Asking for the default queue's size makes the connection reach its backend.
        $this->queue->connection()->size();
    }
}
