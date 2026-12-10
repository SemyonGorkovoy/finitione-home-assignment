<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // One row per deal. `type` picks the rule class that evaluates it
        // (see DiscountRuleInterface::type()); `settings` holds that rule's
        // parameters, e.g. {"category_id": 3, "percent": 10}.
        Schema::create('discount_rules', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->json('settings');
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('discount_rules');
    }
};
