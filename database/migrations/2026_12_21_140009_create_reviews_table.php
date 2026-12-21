<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('restaurant_profile_id')->constrained('restaurant_profiles')->restrictOnDelete();
            $table->foreignId('delivery_partner_id')->nullable()->constrained('delivery_partner_profiles')->nullOnDelete();
            $table->unsignedTinyInteger('restaurant_rating');
            $table->unsignedTinyInteger('delivery_rating')->nullable();
            $table->text('comment')->nullable();
            $table->string('status', 30)->default('published');
            $table->timestamps();

            $table->index(['restaurant_profile_id', 'status'], 'reviews_restaurant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
