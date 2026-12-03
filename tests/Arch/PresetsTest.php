<?php

declare(strict_types=1);

/*
 * Pest's presets, with two deliberate exceptions to the Laravel one:
 * - controllers may have named actions (search, retry, sitemap…), not only the seven resource methods;
 * - Filament panels follow Filament's own `*PanelProvider` naming.
 * The controller rules that still matter are in ArchitectureTest.
 */
arch('laravel conventions')
    ->preset()->laravel()
    ->ignoring(['App\Http\Controllers', 'App\Providers\Filament']);

arch('no insecure functions')->preset()->security();

arch('no debugging or deprecated PHP functions')->preset()->php();
