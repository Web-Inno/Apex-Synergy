<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cod_remittances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_partner_id')->constrained('delivery_partner_profiles')->restrictOnDelete();
            $table->foreignId('rider_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->decimal('amount_collected', 12, 2);
            $table->decimal('amount_remitted', 12, 2)->default(0);
            $table->string('status', 30)->default('pending');
            $table->string('remittance_reference', 150)->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['delivery_partner_id', 'status'], 'cod_remit_partner_status_idx');
            $table->index(['rider_id', 'status'], 'cod_remit_rider_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cod_remittances');
    }
};
