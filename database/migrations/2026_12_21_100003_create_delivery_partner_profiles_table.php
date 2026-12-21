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
        Schema::create('delivery_partner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('vehicle_type', 30);
            $table->string('vehicle_number', 50)->nullable();
            $table->string('nrc_number', 100)->nullable()->unique();
            $table->string('nrc_front_image', 255)->nullable();
            $table->string('nrc_back_image', 255)->nullable();
            $table->string('identity_document', 255)->nullable();
            $table->string('license_document', 255)->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->string('availability_status', 30)->default('offline');
            $table->decimal('current_latitude', 10, 7)->nullable();
            $table->decimal('current_longitude', 10, 7)->nullable();
            $table->timestamp('location_updated_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['verification_status', 'availability_status'], 'delivery_partner_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_partner_profiles');
    }
};
