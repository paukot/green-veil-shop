<?php

declare(strict_types=1);

use App\Models\StripeEvent;
use Carbon\CarbonImmutable;

it('prunes handled Stripe events past their retention but keeps unhandled ones', function () {
    $event = fn (string $id, ?CarbonImmutable $processedAt) => StripeEvent::create([
        'stripe_event_id' => $id,
        'type' => 'checkout.session.completed',
        'payload' => [],
        'processed_at' => $processedAt,
    ]);

    $old = $event('evt_old', now()->subDays(StripeEvent::RETENTION_DAYS + 1));
    $recent = $event('evt_recent', now()->subDay());
    $stuck = $event('evt_stuck', null);

    $this->artisan('model:prune', ['--model' => [StripeEvent::class]])->assertSuccessful();

    expect($old->fresh())->toBeNull();
    expect($recent->fresh())->not->toBeNull();
    expect($stuck->fresh())->not->toBeNull();
});
