<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2)->unique();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_shipping_available')->default(true)->index();
            // Standard VAT rate in basis points (2300 = 23%). Zero outside the EU, where goods
            // leave as zero-rated exports.
            $table->unsignedSmallInteger('vat_rate_bps')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // Standard rates as of 2026. Cosmetics take the standard rate everywhere listed.
        $now = now();
        $countries = [
            // Pre-flagged as shipping destinations (matching existing Checkout defaults)
            ['code' => 'IE', 'name' => 'Ireland', 'vat_rate_bps' => 2300, 'is_active' => true, 'is_shipping_available' => true, 'sort_order' => 1],
            ['code' => 'GB', 'name' => 'United Kingdom', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => true, 'sort_order' => 2],
            ['code' => 'FR', 'name' => 'France', 'vat_rate_bps' => 2000, 'is_active' => true, 'is_shipping_available' => true, 'sort_order' => 3],
            ['code' => 'DE', 'name' => 'Germany', 'vat_rate_bps' => 1900, 'is_active' => true, 'is_shipping_available' => true, 'sort_order' => 4],
            ['code' => 'ES', 'name' => 'Spain', 'vat_rate_bps' => 2100, 'is_active' => true, 'is_shipping_available' => true, 'sort_order' => 5],
            ['code' => 'IT', 'name' => 'Italy', 'vat_rate_bps' => 2200, 'is_active' => true, 'is_shipping_available' => true, 'sort_order' => 6],
            ['code' => 'NL', 'name' => 'Netherlands', 'vat_rate_bps' => 2100, 'is_active' => true, 'is_shipping_available' => true, 'sort_order' => 7],

            // Cosmetic manufacturing & brand origin countries
            ['code' => 'PL', 'name' => 'Poland', 'vat_rate_bps' => 2300, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 10],
            ['code' => 'US', 'name' => 'United States', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 11],
            ['code' => 'KR', 'name' => 'South Korea', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 12],
            ['code' => 'JP', 'name' => 'Japan', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 13],
            ['code' => 'CH', 'name' => 'Switzerland', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 14],
            ['code' => 'CA', 'name' => 'Canada', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 15],
            ['code' => 'SE', 'name' => 'Sweden', 'vat_rate_bps' => 2500, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 16],
            ['code' => 'AU', 'name' => 'Australia', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 17],
            ['code' => 'BE', 'name' => 'Belgium', 'vat_rate_bps' => 2100, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 18],
            ['code' => 'DK', 'name' => 'Denmark', 'vat_rate_bps' => 2500, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 19],
            ['code' => 'FI', 'name' => 'Finland', 'vat_rate_bps' => 2550, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 20],
            ['code' => 'NO', 'name' => 'Norway', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 21],
            ['code' => 'AT', 'name' => 'Austria', 'vat_rate_bps' => 2000, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 22],
            ['code' => 'IL', 'name' => 'Israel', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 23],
            ['code' => 'GR', 'name' => 'Greece', 'vat_rate_bps' => 2400, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 24],
            ['code' => 'PT', 'name' => 'Portugal', 'vat_rate_bps' => 2300, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 25],
            ['code' => 'BR', 'name' => 'Brazil', 'vat_rate_bps' => 0, 'is_active' => true, 'is_shipping_available' => false, 'sort_order' => 26],
        ];

        DB::table('countries')->insert(
            array_map(fn (array $country) => array_merge($country, [
                'created_at' => $now,
                'updated_at' => $now,
            ]), $countries)
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
