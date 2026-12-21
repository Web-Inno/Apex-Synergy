<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('delivery_partner_id')->constrained('delivery_partner_profiles')->restrictOnDelete();
            $table->string('status', 30)->default('pending'); // pending | accepted | rejected | expired | cancelled
            $table->timestamp('offered_at')->useCurrent();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['delivery_partner_id', 'status'], 'delivery_req_partner_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_requests');
    }
};
