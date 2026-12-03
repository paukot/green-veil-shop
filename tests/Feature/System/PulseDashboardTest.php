<?php

declare(strict_types=1);

use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\User;

/**
 * Pulse lives outside the Filament panel and checks the storefront guard by default, so
 * these pin down that only staff with System access reach it, whoever else is signed in.
 */
it('opens the Pulse dashboard for staff with System access', function (AdminUser $admin) {
    $this->actingAs($admin, 'admin')
        ->get('/pulse')
        ->assertOk();
})->with([
    'super admin' => fn () => AdminUser::factory()->superAdmin()->create(),
    'system role' => fn () => AdminUser::factory()
        ->withRole(AdminRole::factory()->withCategories(['system'])->create())
        ->create(),
]);

it('keeps the Pulse dashboard from everyone else', function () {
    $this->get('/pulse')->assertForbidden();

    $this->actingAs(User::factory()->create())->get('/pulse')->assertForbidden();

    $orders = AdminUser::factory()
        ->withRole(AdminRole::factory()->withCategories(['orders', 'shop', 'customers'])->create())
        ->create();
    $this->actingAs($orders, 'admin')->get('/pulse')->assertForbidden();

    $this->actingAs(AdminUser::factory()->demo()->create(), 'admin')->get('/pulse')->assertForbidden();
});

it('links Pulse from the admin panel only for staff who can open it', function () {
    $this->actingAs(AdminUser::factory()->superAdmin()->create(), 'admin')
        ->get('/admin')
        ->assertOk()
        ->assertSee(route('pulse'));

    $this->actingAs(AdminUser::factory()->demo()->create(), 'admin')
        ->get('/admin')
        ->assertOk()
        ->assertDontSee(route('pulse'));
});
