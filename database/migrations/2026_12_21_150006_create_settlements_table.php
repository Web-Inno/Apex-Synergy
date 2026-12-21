<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->restrictOnDelete();
            $table->foreignId('delivery_partner_id')->nullable()->constrained('delivery_partner_profiles')->restrictOnDelete();
            $table->string('settlement_type', 30); // restaurant_payout | biker_payout | cash_remittance
            $table->decimal('amount', 12, 2);
            $table->string('status', 30)->default('pending'); // pending | processed | cancelled
            $table->string('reference', 150)->unique();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
    }
};
