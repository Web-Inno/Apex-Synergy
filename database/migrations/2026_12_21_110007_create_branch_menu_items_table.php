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
        Schema::create('branch_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_branch_id')->constrained('restaurant_branches')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->boolean('is_available')->default(true);
            $table->decimal('price_override', 12, 2)->nullable();
            $table->timestamps();

            $table->unique(['restaurant_branch_id', 'menu_item_id'], 'branch_menu_item_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_menu_items');
    }
};
