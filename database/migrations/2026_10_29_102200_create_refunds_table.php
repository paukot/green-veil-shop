<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per refund, whether issued from the admin panel or straight from the Stripe
     * dashboard. Their sum is mirrored in `orders.refunded_cents`.
     */
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->unsignedInteger('tax_cents')->default(0); // VAT given back, at the order's rate
            $table->char('currency', 3);
            $table->string('credit_note_number')->nullable()->unique();
            $table->string('reason')->nullable();
            $table->string('provider_refund_id')->nullable()->unique();
            $table->foreignId('admin_user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('restocked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
