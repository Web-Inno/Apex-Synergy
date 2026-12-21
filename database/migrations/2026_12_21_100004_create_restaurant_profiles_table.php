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
        Schema::create('restaurant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('logo', 255)->nullable();
            $table->string('cover_image', 255)->nullable();
            $table->string('phone', 20);
            $table->string('email', 255)->nullable();
            $table->string('nrc_number', 100)->nullable()->unique();
            $table->string('nrc_front_image', 255)->nullable();
            $table->string('nrc_back_image', 255)->nullable();
            $table->string('business_document', 255)->nullable();
            $table->decimal('commission_rate', 5, 2)->default(15.00);
            $table->string('approval_status', 30)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index('approval_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurant_profiles');
    }
};
