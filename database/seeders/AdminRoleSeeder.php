<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Permanent Super Admin Role (always exists, all permissions)
        $superAdminRole = AdminRole::updateOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Super Admin',
                'description' => 'Permanent system role with full administrative privileges across all categories.',
                'permissions' => ['*'],
                'is_system' => true,
            ]
        );

        // 2. Standard Functional Roles
        AdminRole::updateOrCreate(
            ['slug' => 'catalog_manager'],
            [
                'name' => 'Catalog Manager',
                'description' => 'Manages products, categories, and promotions.',
                'permissions' => ['shop', 'marketing'],
                'is_system' => false,
            ]
        );

        AdminRole::updateOrCreate(
            ['slug' => 'order_fulfillment'],
            [
                'name' => 'Order Fulfillment',
                'description' => 'Manages orders, shipping, and delivery fulfillment.',
                'permissions' => ['orders'],
                'is_system' => false,
            ]
        );

        AdminRole::updateOrCreate(
            ['slug' => 'customer_support'],
            [
                'name' => 'Customer Support',
                'description' => 'Accesses customer accounts, order history, and shopping carts.',
                'permissions' => ['customers', 'orders'],
                'is_system' => false,
            ]
        );

        AdminRole::updateOrCreate(
            ['slug' => 'finance'],
            [
                'name' => 'Finance & Bookkeeping',
                'description' => 'Accesses transaction logs, payment records, and financial reports.',
                'permissions' => ['finance', 'orders'],
                'is_system' => false,
            ]
        );

        // 3. Read-only role for the public demo account: every area except staff and system,
        // plus moving orders through fulfilment.
        $demoRole = AdminRole::updateOrCreate(
            ['slug' => AdminRole::DEMO_SLUG],
            [
                'name' => 'Demo (read-only)',
                'description' => 'Public portfolio login: sees the whole back office and can mark orders shipped or delivered, but cannot change the catalogue, settings or staff.',
                'permissions' => self::demoPermissions(),
                'is_system' => true,
            ]
        );

        // 4. Accounts. The super admin password comes from the environment; the demo admin's
        // details are public on purpose.
        AdminUser::updateOrCreate(
            ['email' => config('demo.super_admin.email')],
            [
                'name' => 'Admin User',
                'password' => $this->superAdminPassword(),
                'admin_role_id' => $superAdminRole->id,
                'is_active' => true,
            ]
        );

        AdminUser::updateOrCreate(
            ['email' => config('demo.demo_admin.email')],
            [
                'name' => 'Demo Admin',
                'password' => (string) config('demo.demo_admin.password'),
                'admin_role_id' => $demoRole->id,
                'is_active' => true,
            ]
        );
    }

    /**
     * View every area a demo visitor may look at, and fulfil orders. Staff accounts, roles and
     * the Stripe event log stay hidden.
     *
     * @return list<string>
     */
    public static function demoPermissions(): array
    {
        $resources = [
            'product', 'category', 'brand', 'promotion', 'review',
            'order', 'user', 'payment', 'slider_item',
            'delivery_option', 'payment_option', 'country',
        ];

        return [
            ...collect($resources)->flatMap(fn (string $resource): array => ["view_any_{$resource}", "view_{$resource}"])->all(),
            'fulfil_order',
        ];
    }

    /**
     * Locally the familiar "password"; anywhere else the configured one, or a random password
     * printed once so a public deployment never ships with a guessable admin login.
     */
    private function superAdminPassword(): string
    {
        $configured = config('demo.super_admin.password');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        if (app()->environment('local', 'testing')) {
            return 'password';
        }

        $generated = Str::password(24);
        $this->command?->warn('ADMIN_PASSWORD is not set; generated super admin password: '.$generated);

        return $generated;
    }
}
