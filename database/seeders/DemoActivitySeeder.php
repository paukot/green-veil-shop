<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Sample customers with their orders and reviews, on top of an existing catalogue. The nightly
 * demo reset runs only this, which also keeps the dates recent for the admin's charts.
 */
class DemoActivitySeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            OrderSeeder::class,
            OrderItemSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
