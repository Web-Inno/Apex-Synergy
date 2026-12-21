<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_transactions', function (Blueprint $table) {
            $table->foreignId('settlement_id')->constrained('settlements')->cascadeOnDelete();
            $table->foreignId('financial_transaction_id')->unique()->constrained('financial_transactions')->restrictOnDelete();

            $table->primary(['settlement_id', 'financial_transaction_id'], 'settlement_tx_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_transactions');
    }
};
