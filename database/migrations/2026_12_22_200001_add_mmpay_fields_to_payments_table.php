<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_order_id', 120)->nullable()->unique()->after('order_id');
            $table->unsignedBigInteger('amount_mmk')->nullable()->after('amount');
            $table->string('mmpay_transaction_ref', 150)->nullable()->after('transaction_reference');
            $table->foreignId('subscription_invoice_id')->nullable()->after('order_id')
                ->constrained('subscription_invoices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_invoice_id');
            $table->dropUnique(['gateway_order_id']);
            $table->dropColumn(['gateway_order_id', 'amount_mmk', 'mmpay_transaction_ref']);
        });
    }
};
