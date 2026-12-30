<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\Support\SeedImageCatalog;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Throwable;

class FetchSeedImagesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fetch-seed-images
                            {--force : Download again even when a file already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Download the curated seed photography to the public disk';

    /** Downloads running at the same time; low, because most photos come from two hosts. */
    private const int CONCURRENCY = 8;

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $images = new ImageManager(new Driver);
        $downloaded = 0;

        /** @var list<array{string, string}> $failures */
        $failures = [];

        $downloads = SeedImageCatalog::downloads();
        $missing = $this->option('force')
            ? $downloads
            : array_values(array_filter($downloads, fn (array $download): bool => ! $disk->exists($download['path'])));
        $skipped = count($downloads) - count($missing);
        $progress = $this->output->createProgressBar(count($missing));

        foreach (array_chunk($missing, self::CONCURRENCY) as $batch) {
            $responses = Http::pool(fn (Pool $pool): array => array_map(
                fn (array $download) => $pool->connectTimeout(5)->timeout(20)->retry(2, 500, throw: false)->get($download['url']),
                $batch,
            ));

            foreach ($batch as $index => $download) {
                $progress->advance();

                try {
                    $disk->put($download['path'], $this->crop($images, $responses[$index], $download['width'], $download['height']));
                    $downloaded++;
                } catch (Throwable $exception) {
                    $failures[] = [$download['path'], $exception->getMessage()];
                }
            }
        }

        $progress->finish();
        $this->newLine(2);

        $this->info("Downloaded {$downloaded}, skipped {$skipped} existing, failed ".count($failures).'.');

        if ($failures !== []) {
            $this->table(['File', 'Reason'], $failures);
            $this->error('Some seed images could not be downloaded. Replace them in database/seeders/Support/seed-photos.json.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * The downloaded photo, cropped around its centre so every product card has the same shape.
     * Smaller photos keep their own size.
     *
     * @throws Throwable when the download failed or is not an image
     */
    private function crop(ImageManager $images, Response|Throwable $response, int $width, int $height): string
    {
        if ($response instanceof Throwable) {
            throw $response;
        }

        $response->throw();

        return (string) $images->decodeBinary($response->body())
            ->coverDown($width, $height)
            ->encodeUsingFormat(Format::JPEG, quality: 82);
    }
}
