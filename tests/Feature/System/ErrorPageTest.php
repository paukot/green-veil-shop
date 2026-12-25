<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('gives the error page the site name and address when no route matches', function () {
    config([
        'app.debug' => false,
        'app.name' => 'Green Veil',
        'app.url' => 'https://shop.example/',
    ]);

    $response = $this->get('/this-page-does-not-exist');

    $response->assertNotFound()->assertInertia(fn (Assert $page) => $page
        ->component('Error')
        ->where('status', 404)
        ->where('name', 'Green Veil')
        ->where('app_url', 'https://shop.example'));
});
