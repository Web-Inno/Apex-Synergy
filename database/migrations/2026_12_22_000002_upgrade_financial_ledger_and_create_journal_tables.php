<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->string('idempotency_key', 150)->nullable()->unique()->after('reference');
            $table->string('source_type', 100)->nullable()->after('idempotency_key');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->foreignId('rider_id')->nullable()->after('restaurant_profile_id')->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->after('rider_id')->constrained('users')->nullOnDelete();
            $table->string('currency', 10)->default('MMK')->after('amount');
            $table->string('status', 30)->default('posted')->after('currency');
            $table->foreignId('reversed_transaction_id')->nullable()->after('status')->constrained('financial_transactions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('description')->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable()->after('created_by');
            $table->timestamp('updated_at')->nullable()->after('created_at');

            $table->index(['source_type', 'source_id'], 'fin_tx_source_idx');
            $table->index(['restaurant_profile_id', 'transaction_type', 'status'], 'fin_tx_rest_type_status_idx');
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions')->cascadeOnDelete();
            $table->string('reference', 150)->unique();
            $table->string('idempotency_key', 150)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('status', 30)->default('posted');
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->string('account_code', 80);
            $table->string('account_name', 120);
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->string('currency', 10)->default('MMK');
            $table->string('memo', 255)->nullable();
            $table->timestamps();

            $table->index(['account_code', 'created_at'], 'jl_account_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');

        Schema::table('financial_transactions', function (Blueprint $table) {
            $table->dropIndex('fin_tx_source_idx');
            $table->dropIndex('fin_tx_rest_type_status_idx');
            $table->dropConstrainedForeignId('rider_id');
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('reversed_transaction_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'idempotency_key',
                'source_type',
                'source_id',
                'currency',
                'status',
                'posted_at',
                'updated_at',
            ]);
        });
    }
};
