<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_refund_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('account_holder_name', 150);
            $table->string('receiving_phone', 30)->nullable();
            $table->string('bank_account_number', 60)->nullable();
            $table->string('qr_image_path', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_active'], 'cust_refund_dest_user_idx');
        });

        Schema::table('refunds', function (Blueprint $table) {
            // This migration runs before the later refund-allocation migration
            // that adds refund_type, so position the column after an existing field.
            $table->string('refund_method', 30)->default('original_payment')->after('status');
            $table->foreignId('customer_refund_destination_id')->nullable()->after('refund_method')
                ->constrained('customer_refund_destinations')->nullOnDelete();
            $table->json('destination_snapshot')->nullable()->after('customer_refund_destination_id');
            $table->string('execution_method', 50)->nullable()->after('destination_snapshot');
            $table->string('external_transaction_reference', 150)->nullable()->unique()->after('execution_method');
            $table->string('transfer_receipt_path', 255)->nullable()->after('external_transaction_reference');
            $table->text('admin_note')->nullable()->after('reason');
            $table->text('rejection_reason')->nullable()->after('admin_note');
            $table->text('failed_reason')->nullable()->after('rejection_reason');
            // requested_by is added by a later migration; do not depend on it here.
            $table->foreignId('approved_by')->nullable()->after('processed_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_refund_destination_id');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropUnique(['external_transaction_reference']);
            $table->dropColumn([
                'refund_method',
                'destination_snapshot',
                'execution_method',
                'external_transaction_reference',
                'transfer_receipt_path',
                'admin_note',
                'rejection_reason',
                'failed_reason',
                'approved_at',
            ]);
        });

        Schema::dropIfExists('customer_refund_destinations');
    }
};
