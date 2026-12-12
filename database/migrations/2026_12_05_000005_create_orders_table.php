<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('total_amount', 15, 2);
            $table->decimal('admin_fee', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2);
            $table->enum('status', [
                'pending_payment',
                'paid',
                'verified_by_admin',
                'processing',
                'shipped',
                'completed',
                'cancelled',
                'refunded',
            ])->default('pending_payment');
            $table->string('shipping_name');
            $table->string('shipping_phone', 30);
            $table->text('shipping_address');
            $table->string('courier', 60)->default('JNE Reguler');
            $table->string('tracking_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('escrow_released_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
