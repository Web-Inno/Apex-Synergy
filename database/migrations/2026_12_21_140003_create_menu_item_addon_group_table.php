<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_item_addon_group', function (Blueprint $table) {
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->foreignId('addon_group_id')->constrained('addon_groups')->cascadeOnDelete();

            $table->primary(['menu_item_id', 'addon_group_id'], 'menu_item_addon_group_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_item_addon_group');
    }
};
