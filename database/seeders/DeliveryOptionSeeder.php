<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DeliveryOption;
use Illuminate\Database\Seeder;

class DeliveryOptionSeeder extends Seeder
{
    public function run(): void
    {
        $options = [
            [
                'code' => 'standard',
                'price_cents' => 499,
                'free_threshold_cents' => 5000,
                'estimated_days_min' => 3,
                'estimated_days_max' => 5,
                'is_active' => true,
                'sort_order' => 0,
                'name' => 'Standard Delivery',
                'description' => 'Delivered in 3-5 business days.',
            ],
            [
                'code' => 'express',
                'price_cents' => 999,
                'free_threshold_cents' => 10000,
                'estimated_days_min' => 1,
                'estimated_days_max' => 2,
                'is_active' => true,
                'sort_order' => 1,
                'name' => 'Express Delivery',
                'description' => 'Delivered in 1-2 business days.',
            ],
            [
                'code' => 'pickup',
                'price_cents' => 0,
                'free_threshold_cents' => null,
                'estimated_days_min' => null,
                'estimated_days_max' => null,
                'is_active' => true,
                'sort_order' => 2,
                'name' => 'Click & Collect',
                'description' => 'Pick up your order in store.',
            ],
        ];

        foreach ($options as $option) {
            DeliveryOption::updateOrCreate(['code' => $option['code']], $option);
        }
    }
}
