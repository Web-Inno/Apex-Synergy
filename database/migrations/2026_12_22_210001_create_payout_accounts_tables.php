<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('type', 30)->default('mobile_wallet');
            $table->boolean('requires_phone')->default(true);
            $table->boolean('requires_account_number')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type', 120);
            $table->unsignedBigInteger('owner_id');
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('account_holder_name', 150);
            $table->string('receiving_phone', 30)->nullable();
            $table->string('bank_account_number', 60)->nullable();
            $table->string('qr_image_path', 255)->nullable();
            $table->string('description', 500)->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->text('rejection_reason')->nullable();
            $table->text('suspension_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['owner_type', 'owner_id'], 'payout_accounts_owner_idx');
            $table->index(['verification_status', 'is_active'], 'payout_accounts_status_idx');
        });

        Schema::create('payout_account_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payout_account_id')->constrained('payout_accounts')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payout_account_id', 'created_at'], 'payout_verif_account_idx');
        });

        Schema::table('settlements', function (Blueprint $table) {
            $table->foreignId('payout_account_id')->nullable()->after('delivery_partner_id')
                ->constrained('payout_accounts')->nullOnDelete();
            $table->json('payout_account_snapshot')->nullable()->after('payout_account_id');
            $table->string('external_transaction_reference', 150)->nullable()->after('reference');
            $table->string('transfer_receipt_path', 255)->nullable()->after('external_transaction_reference');
        });
    }

    public function down(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payout_account_id');
            $table->dropColumn(['payout_account_snapshot', 'external_transaction_reference', 'transfer_receipt_path']);
        });

        Schema::dropIfExists('payout_account_verifications');
        Schema::dropIfExists('payout_accounts');
        Schema::dropIfExists('payment_methods');
    }
};
