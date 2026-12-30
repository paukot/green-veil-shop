<?php

declare(strict_types=1);

use App\Models\AdminRole;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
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

describe('nightly reset', function () {
    beforeEach(function () {
        config(['demo.enabled' => true]);
        DeliveryOption::factory()->standard()->create();
        PaymentOption::factory()->bankTransfer()->create();
    });

    it('puts bought stock and promotion uses back, once', function () {
        $promotion = Promotion::factory()->create(['times_used' => 6]);
        $variant = ProductVariant::factory()->create(['track_inventory' => true, 'stock_quantity' => 7]);
        $order = Order::factory()->create(['promotion_id' => $promotion->id]);
        OrderItem::factory()->for($order)->create([
            'product_id' => $variant->product_id, 'product_variant_id' => $variant->id, 'quantity' => 3,
        ]);

        // The second night finds only sample orders, which never took any stock.
        $this->artisan('app:demo-reset')->assertSuccessful();
        $this->artisan('app:demo-reset')->assertSuccessful();

        expect($variant->fresh()->stock_quantity)->toBe(10);
        expect($promotion->fresh()->times_used)->toBe(5);
    });

    it('replaces visitor accounts and orders with sample ones', function () {
        ProductVariant::factory()->create();
        $order = Order::factory()->create();
        $visitor = User::factory()->create(['email' => 'visitor@example.com']);
        $shopper = User::factory()->create(['email' => config('demo.customer.email'), 'password' => 'changed-by-a-visitor']);

        $this->artisan('app:demo-reset')->assertSuccessful();

        $this->assertModelMissing($order);
        $this->assertModelMissing($visitor);
        $this->assertModelMissing($shopper);
        $this->assertDatabaseHas('orders', ['number' => 'GV-DEMO-0001']);
        expect(auth('web')->validate(config('demo.customer')))->toBeTrue();
        expect(User::min('id'))->toBeGreaterThan($shopper->id);
    });

    it('leaves the catalogue as it is and the shop open', function () {
        $product = Product::factory()->withoutVariants()->create(['name' => 'Edited by the owner', 'rating_count' => 4, 'rating_avg' => 1.5]);
        $soldOut = ProductVariant::factory()->for($product)->create(['stock_quantity' => 0, 'is_active' => false]);

        $this->artisan('app:demo-reset')->assertSuccessful()->doesntExpectOutputToContain('Emptied');

        expect(Product::sole())->name->toBe('Edited by the owner')->rating_count->toBe(0)->rating_avg->toBeNull();
        expect($soldOut->fresh()->stock_quantity)->toBe(0);
        expect(app()->isDownForMaintenance())->toBeFalse();
    });
});

it('empties every table and seeds the demo again on a full reset', function () {
    config(['demo.enabled' => true]);
    Order::factory()->count(2)->create();
    User::factory()->create(['email' => 'visitor@example.com']);

    commitDatabaseWrites();

    $this->artisan('app:demo-reset', ['--full' => true, '--seeder' => AdminRoleSeeder::class])->assertSuccessful();

    expect(Order::count())->toBe(0);
    expect(User::where('email', 'visitor@example.com')->exists())->toBeFalse();
    expect(AdminRole::where('slug', AdminRole::DEMO_SLUG)->exists())->toBeTrue();
    expect(app()->isDownForMaintenance())->toBeFalse();
});

it('keeps the countries, so seed data that refers to them can be restored', function () {
    config(['demo.enabled' => true]);
    Storage::fake('public');

    commitDatabaseWrites();

    $this->artisan('app:demo-reset', ['--full' => true, '--seeder' => BrandSeeder::class])->assertSuccessful();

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
