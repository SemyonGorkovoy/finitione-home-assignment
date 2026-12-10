<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A line gets at most one discount (they don't stack), so it lives on
     * the order item. The deal's name is copied, like the unit price, so a
     * renamed or deleted deal doesn't rewrite past orders. `line_total` and
     * `total` stay the amounts charged, after discounts.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('discount_rule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('discount_name')->nullable();
            $table->decimal('discount_amount', 10, 2)->default(0);
        });

        Schema::table('sub_orders', function (Blueprint $table) {
            $table->decimal('discount_total', 10, 2)->default(0);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('discount_total', 10, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('discount_total');
        });

        Schema::table('sub_orders', function (Blueprint $table) {
            $table->dropColumn('discount_total');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('discount_rule_id');
            $table->dropColumn(['discount_name', 'discount_amount']);
        });
    }
};
