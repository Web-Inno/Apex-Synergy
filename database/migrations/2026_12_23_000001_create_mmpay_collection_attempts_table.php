<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mmpay_collection_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('payable_type', 64);
            $table->unsignedBigInteger('payable_id');
            $table->string('gateway_order_id', 100)->unique();
            $table->unsignedBigInteger('amount_mmk');
            $table->string('currency', 10)->default('MMK');
            $table->string('status', 32)->default('pending');
            $table->string('vendor_qr_ref_id', 150)->nullable();
            $table->text('qr_string')->nullable();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider_status', 40)->nullable();
            $table->unsignedBigInteger('provider_amount')->nullable();
            $table->string('provider_currency', 10)->nullable();
            $table->text('reconciliation_note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['payable_type', 'payable_id', 'status'], 'mmpay_collections_payable_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mmpay_collection_attempts');
    }
};

