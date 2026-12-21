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
        Schema::create('restaurant_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_profile_id')->constrained('restaurant_profiles')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('phone', 20);
            $table->string('email', 255)->nullable();
            $table->text('address');
            $table->string('city', 100)->nullable();
            $table->string('township', 100)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('delivery_radius_km', 5, 2)->default(5.00);
            $table->string('business_document', 255)->nullable();
            $table->decimal('minimum_order_amount', 12, 2)->default(0);
            $table->unsignedInteger('average_preparation_time')->default(20);
            $table->boolean('is_main')->default(false);
            $table->string('approval_status', 30)->default('pending');
            $table->string('operating_status', 30)->default('offline');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['restaurant_profile_id', 'approval_status'], 'branch_profile_approval_idx');
            $table->index(['approval_status', 'operating_status'], 'branch_approval_operating_idx');
            $table->index(['approval_status', 'operating_status', 'latitude', 'longitude'], 'branch_geo_lookup_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurant_branches');
    }
};
