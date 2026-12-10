<?php

declare(strict_types=1);

use App\Models\AdminRole;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\BrandSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;

it('refuses to touch the data when demo mode is off', function () {
    config(['demo.enabled' => false]);
    $order = Order::factory()->create();

    $this->artisan('app:demo-reset')->assertFailed();

    expect($order->fresh())->not->toBeNull();
});

it('empties the visitor data and seeds the demo again', function () {
    config(['demo.enabled' => true]);
    Order::factory()->count(2)->create();
    User::factory()->create(['email' => 'visitor@example.com']);

    commitDatabaseWrites();

    $this->artisan('app:demo-reset', ['--seeder' => AdminRoleSeeder::class])->assertSuccessful();

    expect(Order::count())->toBe(0);
    expect(User::where('email', 'visitor@example.com')->exists())->toBeFalse();
    expect(AdminRole::where('slug', AdminRole::DEMO_SLUG)->exists())->toBeTrue();
    expect(app()->isDownForMaintenance())->toBeFalse();
});

it('keeps the countries, so seed data that refers to them can be restored', function () {
    config(['demo.enabled' => true]);
    Storage::fake('public');

    commitDatabaseWrites();

    $this->artisan('app:demo-reset', ['--seeder' => BrandSeeder::class])->assertSuccessful();

    $this->assertDatabaseHas('brands', ['slug' => 'maybelline-new-york', 'country_of_origin' => 'US']);
});

it('schedules the nightly reset only while demo mode and the reset are both on', function (bool $demo, bool $reset, bool $runs) {
    config(['demo.enabled' => $demo, 'demo.reset_enabled' => $reset]);

    $event = collect(app(Schedule::class)->events())
        ->sole(fn (Event $event): bool => str_contains((string) $event->command, 'app:demo-reset'));

    expect($event->filtersPass(app()))->toBe($runs);
})->with([
    'both on' => [true, true, true],
    'reset off' => [true, false, false],
    'demo mode off' => [false, true, false],
]);
