<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An append-only history of an order's lifecycle: one row per change of its fulfilment or
     * payment status, with both statuses as they were before and after, and who made the change.
     */
    public function up(): void
    {
        Schema::create('order_status_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable(); // null for the placement row
            $table->string('to_status'); // App\Enums\OrderStatus
            $table->string('from_payment_status')->nullable();
            $table->string('to_payment_status'); // App\Enums\PaymentStatus
            $table->nullableMorphs('actor'); // User, AdminUser, or null for the system (webhooks, scheduler)
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_transitions');
    }
};
