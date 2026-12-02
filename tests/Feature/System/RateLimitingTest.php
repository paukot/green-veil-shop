<?php

declare(strict_types=1);

use App\Models\Product;

/*
 * Each throttled endpoint answers 429 once a visitor goes over its budget. The requests carry
 * no valid payload on purpose: the throttle counts every attempt, not only successful ones,
 * which is what stops a script guessing promotion codes or registering accounts in bulk.
 */

it('stops a visitor who goes over an endpoint\'s budget', function (string $method, Closure $uri, int $budget, bool $signedIn) {
    if ($signedIn) {
        actingAsCustomer();
    }
    $url = $uri();

    for ($attempt = 1; $attempt <= $budget; $attempt++) {
        expect($this->json($method, $url)->status())->not->toBe(429, "Attempt {$attempt} of {$budget} was refused.");
    }

    $this->json($method, $url)->assertTooManyRequests();
})->with([
    'registering, 5 a minute per IP' => ['POST', fn (): string => '/register', 5, false],
    'product search, 60 a minute' => ['GET', fn (): string => '/products/search?q=rose', 60, false],
    'placing an order, 10 a minute' => ['POST', fn (): string => '/checkout', 10, false],
    'retrying a payment, 10 a minute' => ['POST', fn (): string => '/checkout/retry/no-such-order', 10, false],
    'invoice downloads, 30 a minute' => ['GET', fn (): string => '/orders/no-such-order/invoice', 30, false],
    'writing reviews, 10 an hour' => ['POST', fn (): string => '/products/'.Product::factory()->create()->slug.'/reviews', 10, true],
]);

it('budgets registrations per IP address, so one visitor cannot lock out another', function () {
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->postJson('/register');
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->postJson('/register')->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])->postJson('/register')->assertUnprocessable();
});
