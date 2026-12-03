<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Cache\StorefrontCache;
use Illuminate\Console\Command;

class CacheFlushCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:cache-flush';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Make every cached storefront entry stale (navigation, facets, home page, options)';

    public function handle(): int
    {
        StorefrontCache::flush();

        $this->components->info('Storefront cache flushed.');

        return self::SUCCESS;
    }
}
