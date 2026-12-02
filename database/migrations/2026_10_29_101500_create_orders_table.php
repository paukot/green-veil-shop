<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique(); // the only identifier that reaches URLs
            $table->string('number')->unique(); // human-readable, e.g. GV-7KQ2M9XA
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('delivery_option_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_option_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('promotion_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('pending_payment'); // App\Enums\OrderStatus
            $table->string('payment_status')->default('unpaid'); // App\Enums\PaymentStatus
            $table->string('stripe_session_id')->nullable()->index();
            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->string('stripe_charge_id')->nullable()->index();

            // Totals, in cents, frozen when the order is placed
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('discount_cents')->default(0);
            $table->unsignedInteger('shipping_cents')->default(0);
            $table->unsignedInteger('tax_cents')->default(0); // VAT included in the total, lines + delivery
            $table->unsignedInteger('shipping_tax_cents')->default(0);
            $table->unsignedSmallInteger('tax_rate_bps')->default(0); // the shipping country's rate when placed
            $table->unsignedInteger('total_cents');
            $table->unsignedInteger('refunded_cents')->default(0);
            $table->char('currency', 3);

            // Customer snapshot
            $table->string('customer_name');
            $table->string('customer_email')->index();
            $table->string('customer_phone')->nullable();
            $table->json('shipping_address')->nullable();
            $table->char('shipping_country', 2)->nullable()->index(); // for VAT reporting per destination
            $table->json('billing_address')->nullable();
            $table->text('notes')->nullable();

            $table->timestamp('placed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reservations_released_at')->nullable();
            $table->string('invoice_number')->nullable()->unique(); // gapless, issued once paid
            $table->timestamp('invoiced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'payment_status', 'placed_at']);
            $table->index(['user_id', 'placed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
