<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_settings', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type', 30); // restaurant | delivery_partner
            $table->string('frequency', 20); // daily | weekly | monthly
            $table->decimal('minimum_amount', 12, 2)->default(0);
            $table->string('cutoff_time', 8)->default('23:59:59');
            $table->string('timezone', 64)->default('Asia/Yangon');
            $table->boolean('is_enabled')->default(true);
            $table->boolean('requires_approval')->default(true);
            $table->boolean('allow_recipient_selection')->default(true);
            $table->boolean('allow_below_threshold_manual')->default(true);
            $table->timestamps();

            $table->unique(['recipient_type', 'frequency'], 'stl_settings_type_freq_uq');
        });

        Schema::create('settlement_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type', 30); // restaurant | delivery_partner
            $table->unsignedBigInteger('recipient_id');
            $table->string('frequency', 20); // daily | weekly | monthly
            $table->string('pending_frequency', 20)->nullable();
            $table->timestamp('effective_from')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['recipient_type', 'recipient_id'], 'stl_pref_recipient_uq');
        });

        Schema::table('settlements', function (Blueprint $table) {
            $table->string('frequency', 20)->nullable()->after('settlement_type');
            $table->string('cycle_key', 64)->nullable()->after('frequency');
            $table->decimal('gross_amount', 12, 2)->default(0)->after('amount');
            $table->decimal('deductions_amount', 12, 2)->default(0)->after('gross_amount');
            $table->decimal('adjustments_amount', 12, 2)->default(0)->after('deductions_amount');
            $table->decimal('net_payable', 12, 2)->default(0)->after('adjustments_amount');
            $table->string('currency', 10)->default('MMK')->after('net_payable');
            $table->unsignedInteger('transaction_count')->default(0)->after('currency');
            $table->foreignId('generated_by')->nullable()->after('processed_by')->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable()->after('generated_by');
            $table->foreignId('approved_by')->nullable()->after('generated_at')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->timestamp('paid_at')->nullable()->after('processed_at');
            $table->text('failure_reason')->nullable()->after('notes');
            $table->text('cancellation_reason')->nullable()->after('failure_reason');

            $table->unique(['settlement_type', 'restaurant_profile_id', 'frequency', 'cycle_key'], 'stl_rest_cycle_uq');
            $table->unique(['settlement_type', 'delivery_partner_id', 'frequency', 'cycle_key'], 'stl_biker_cycle_uq');
        });

        Schema::create('payout_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained('settlements')->restrictOnDelete();
            $table->foreignId('payout_account_id')->nullable()->constrained('payout_accounts')->nullOnDelete();
            $table->string('payout_reference', 120)->unique();
            $table->string('payout_method', 50);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('MMK');
            $table->string('external_transaction_reference', 150)->nullable()->unique();
            $table->string('status', 30)->default('processing'); // processing | paid | failed
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('receipt_path', 255)->nullable();
            $table->text('failure_reason')->nullable();
            $table->string('idempotency_key', 150)->unique();
            $table->timestamps();

            $table->index(['settlement_id', 'status'], 'payout_exec_stl_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_executions');

        Schema::table('settlements', function (Blueprint $table) {
            $table->dropUnique('stl_rest_cycle_uq');
            $table->dropUnique('stl_biker_cycle_uq');
            $table->dropConstrainedForeignId('generated_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'frequency',
                'cycle_key',
                'gross_amount',
                'deductions_amount',
                'adjustments_amount',
                'net_payable',
                'currency',
                'transaction_count',
                'generated_at',
                'approved_at',
                'paid_at',
                'failure_reason',
                'cancellation_reason',
            ]);
        });

        Schema::dropIfExists('settlement_preferences');
        Schema::dropIfExists('settlement_settings');
    }
};
