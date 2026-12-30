<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Portfolio Demo Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, the storefront shows the demo notice and Stripe test card,
    | and every night the accounts, orders and reviews visitors made are
    | cleared and the stock they bought is put back. The catalogue and the
    | settings, which visitors cannot change, are left alone.
    |
    */

    'enabled' => (bool) env('APP_DEMO_MODE', false),

    'notice' => env(
        'APP_DEMO_NOTICE',
        'Demo shop: no real payments or deliveries. Please don’t enter real personal details.
                Admin panel is available in demo mode <a href="/admin" class="text-green-400 font-extrabold">HERE</a>,
                demo credentials are already prefilled'
    ),

    /** Stripe's published test card, shown in the banner and at checkout. */
    'test_card' => [
        'number' => '4242 4242 4242 4242',
        'expiry' => 'any future date',
        'cvc' => 'any 3 digits',
    ],

    /** Turns off only the scheduled reset; the rest of demo mode stays on. */
    'reset_enabled' => (bool) env('DEMO_RESET_ENABLED', true),

    /** Time of the nightly reset, in the application timezone. */
    'reset_at' => env('DEMO_RESET_AT', '03:30'),

    /*
    |--------------------------------------------------------------------------
    | Seeded Accounts
    |--------------------------------------------------------------------------
    |
    | The demo admin can look at everything and move orders along, but cannot
    | change the catalogue, settings, staff or its own sign-in details. The
    | super admin password must come from the environment outside local
    | development; without one the seeder generates a random password.
    |
    */

    'demo_admin' => [
        'email' => env('DEMO_ADMIN_EMAIL', 'demo@example.com'),
        'password' => env('DEMO_ADMIN_PASSWORD', 'demo-admin'),
    ],

    'super_admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'customer' => [
        'email' => env('DEMO_CUSTOMER_EMAIL', 'customer@example.com'),
        'password' => env('DEMO_CUSTOMER_PASSWORD', 'password'),
    ],

];
