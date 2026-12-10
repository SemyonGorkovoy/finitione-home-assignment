<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The shop lists products ordered by name, then id, a page at a time,
     * optionally only from some categories (App\Queries\ProductListings):
     *
     * - (name, id) serves the unfiltered list in order, so a page is read
     *   straight off the index instead of sorting the whole table.
     * - (product_category_id, name, id) finds a category's products already
     *   in order, and counts them for the category badges.
     *
     * Whether a product has an offer is answered by the offers index that
     * starts with product_id.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['name', 'id']);
            $table->index(['product_category_id', 'name', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * MySQL drops the index it made for the product_category_id foreign key
     * once (product_category_id, name, id) can serve it, and refuses to drop
     * that one while no other index starts with product_category_id. So a
     * plain index goes back first.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index('product_category_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['name', 'id']);
            $table->dropIndex(['product_category_id', 'name', 'id']);
        });
    }
};
