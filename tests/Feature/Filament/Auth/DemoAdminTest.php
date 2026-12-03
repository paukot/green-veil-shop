<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\Product;
use Database\Seeders\AdminRoleSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->demo = AdminUser::factory()->demo()->create([
        'email' => 'demo@example.com',
        'password' => Hash::make('demo-admin'),
    ]);
});

it('lets the demo admin look at the catalogue and orders without opening their edit forms', function () {
    $product = Product::factory()->create();
    $order = Order::factory()->create();

    $this->actingAs($this->demo, 'admin');

    $this->get('/admin/products')->assertOk();
    $this->get("/admin/products/{$product->id}")->assertOk()->assertSee($product->name);
    $this->get("/admin/products/{$product->id}/edit")->assertForbidden();
    $this->get('/admin/products/create')->assertForbidden();

    $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee($order->number);
    $this->get("/admin/orders/{$order->id}/edit")->assertForbidden();
});

it('keeps staff accounts and roles out of the demo admin’s reach', function () {
    $this->actingAs($this->demo, 'admin');

    $this->get('/admin/admin-users')->assertForbidden();
    $this->get('/admin/admin-roles')->assertForbidden();
});

it('lets the demo admin move an order through fulfilment but not refund or cancel it', function () {
    $paid = Order::factory()->create([
        'status' => OrderStatus::Processing,
        'payment_status' => PaymentStatus::Paid,
    ]);

    Livewire::actingAs($this->demo, 'admin')
        ->test(ViewOrder::class, ['record' => $paid->id])
        ->assertActionHidden('refund')
        ->callAction('markShipped');

    expect($paid->fresh()->status)->toBe(OrderStatus::Shipped);

    $unpaid = Order::factory()->pendingPayment()->create();

    Livewire::actingAs($this->demo, 'admin')
        ->test(ViewOrder::class, ['record' => $unpaid->id])
        ->assertActionHidden('cancelOrder');
});

it('refuses changes to the demo admin’s own profile', function () {
    Livewire::actingAs($this->demo, 'admin')
        ->test(EditProfile::class)
        ->assertFormFieldDisabled('email')
        ->assertFormFieldDisabled('password')
        ->assertActionDoesNotExist('save')
        ->call('save');

    $demo = $this->demo->fresh();
    expect($demo->email)->toBe('demo@example.com');
    expect(Hash::check('demo-admin', $demo->password))->toBeTrue();
});

it('seeds the demo admin and never gives the super admin a guessable password outside local', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config(['demo.super_admin.password' => null]);

    // Run directly: db:seed asks for confirmation in production.
    app(AdminRoleSeeder::class)->run();

    $superAdmin = AdminUser::query()->where('email', config('demo.super_admin.email'))->sole();
    expect(Hash::check('password', $superAdmin->password))->toBeFalse();
    expect($superAdmin->isSuperAdmin())->toBeTrue();

    $demo = AdminUser::query()->where('email', config('demo.demo_admin.email'))->sole();
    expect($demo->isDemo())->toBeTrue();
    expect(Hash::check((string) config('demo.demo_admin.password'), $demo->password))->toBeTrue();
});

it('fills the admin sign-in form with the demo account only in demo mode', function () {
    config(['demo.enabled' => true]);

    Livewire::test(Login::class)
        ->assertSet('data.email', config('demo.demo_admin.email'))
        ->call('authenticate')
        ->assertRedirect();

    expect(auth('admin')->user()?->is($this->demo))->toBeTrue();

    auth('admin')->logout();
    config(['demo.enabled' => false]);

    Livewire::test(Login::class)->assertSet('data.email', null);
});
