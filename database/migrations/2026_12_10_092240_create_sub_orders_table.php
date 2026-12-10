<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One per vendor in an order. NotifyVendorJob sets notified_at.
     */
    public function up(): void
    {
        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // A vendor with orders can't be deleted, so order history stays whole.
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->decimal('total', 10, 2);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'vendor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_orders');
    }
};
