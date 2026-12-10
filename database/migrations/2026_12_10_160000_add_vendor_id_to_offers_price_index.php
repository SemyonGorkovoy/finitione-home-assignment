<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The cheapest-offer lookup ranks a product's offers by price, then by
     * vendor id for a tie, so the index covers all three columns.
     *
     * The new index is added before the old one is dropped: MySQL may be
     * using the old one for the product_id foreign key, and refuses to drop
     * it while no other index starts with product_id.
     */
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->index(['product_id', 'price', 'vendor_id']);
        });

        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'price']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->index(['product_id', 'price']);
        });

        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'price', 'vendor_id']);
        });
    }
};
