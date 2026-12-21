<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->restrictOnDelete();
            $table->string('transaction_type', 50);
            $table->decimal('amount', 12, 2);
            $table->string('reference', 150)->unique();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['transaction_type', 'created_at'], 'fin_tx_type_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
