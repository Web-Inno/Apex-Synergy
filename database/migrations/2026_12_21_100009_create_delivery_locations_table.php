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
        Schema::create('delivery_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_partner_profile_id')
                ->constrained('delivery_partner_profiles')
                ->cascadeOnDelete();
            $table->string('tracking_code', 64)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamp('recorded_at');

            $table->index(['delivery_partner_profile_id', 'recorded_at'], 'delivery_loc_partner_time_idx');
            $table->index(['tracking_code', 'recorded_at'], 'delivery_loc_tracking_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_locations');
    }
};
