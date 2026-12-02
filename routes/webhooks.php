<?php

declare(strict_types=1);

use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Machine-to-machine endpoints. Loaded without the `web` middleware group, so no session,
| cookies or CSRF check: each provider authenticates its calls with a signature instead.
*/

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])->name('stripe.webhook');
