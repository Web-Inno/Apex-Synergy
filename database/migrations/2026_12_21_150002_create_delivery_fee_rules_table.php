<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_zone_id')->constrained('service_zones')->cascadeOnDelete();
            $table->decimal('minimum_distance_km', 6, 2);
            $table->decimal('maximum_distance_km', 6, 2)->nullable();
            $table->decimal('fee', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_fee_rules');
    }
};
