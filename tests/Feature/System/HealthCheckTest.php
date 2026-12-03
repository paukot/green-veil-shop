<?php

declare(strict_types=1);

it('reports healthy when the database, cache and queue answer', function () {
    $this->get('/up')->assertOk();
});

it('reports unhealthy when a service the shop needs is unreachable', function () {
    config([
        'queue.default' => 'unreachable',
        'queue.connections.unreachable' => ['driver' => 'database', 'connection' => 'missing', 'table' => 'jobs', 'queue' => 'default'],
    ]);

    $this->get('/up')->assertInternalServerError();
});

it('keeps answering during maintenance, such as the nightly demo reset', function () {
    $this->artisan('down')->assertSuccessful();

    try {
        $this->get('/up')->assertOk();
        $this->get('/')->assertServiceUnavailable();
    } finally {
        $this->artisan('up');
    }
});
