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
        Schema::create('cuisine_category_restaurant', function (Blueprint $table) {
            $table->foreignId('restaurant_profile_id')->constrained('restaurant_profiles')->cascadeOnDelete();
            $table->foreignId('cuisine_category_id')->constrained('cuisine_categories')->cascadeOnDelete();

            $table->primary(['restaurant_profile_id', 'cuisine_category_id'], 'cuisine_restaurant_primary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cuisine_category_restaurant');
    }
};
