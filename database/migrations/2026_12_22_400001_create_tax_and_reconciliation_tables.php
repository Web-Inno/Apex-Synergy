<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 60)->unique();
            $table->string('tax_type', 40)->default('commercial_tax'); // commercial_tax | vat | service_tax
            $table->decimal('rate_percent', 6, 3);
            $table->string('jurisdiction', 100)->default('MM');
            $table->boolean('is_inclusive')->default(false);
            $table->string('collection_responsibility', 30)->default('platform'); // platform | restaurant
            $table->string('registration_number', 100)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('priority')->default(100);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at'], 'tax_rules_active_sched_idx');
        });

        Schema::create('tax_rule_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_rule_id')->constrained('tax_rules')->cascadeOnDelete();
            $table->string('transaction_type', 50); // food_sales | delivery_fees | service_fees | restaurant_commissions | subscription_fees | advertisement_fees | sponsorship_fees
            $table->boolean('is_taxable')->default(true);
            $table->string('taxable_base_mode', 30)->default('after_discount'); // after_discount | before_discount
            $table->timestamps();

            $table->unique(['tax_rule_id', 'transaction_type'], 'trs_rule_tx_uniq');
        });

        Schema::create('order_tax_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('tax_rule_id')->nullable()->constrained('tax_rules')->nullOnDelete();
            $table->string('transaction_type', 50);
            $table->string('tax_name_snapshot', 120);
            $table->string('tax_type_snapshot', 40);
            $table->decimal('rate_percent_snapshot', 6, 3);
            $table->boolean('is_inclusive_snapshot')->default(false);
            $table->string('collection_responsibility_snapshot', 30)->default('platform');
            $table->decimal('taxable_base', 12, 2);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('refunded_tax_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['order_id', 'transaction_type'], 'otd_order_tx_idx');
        });

        Schema::create('tax_liabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('financial_transaction_id')->nullable()->constrained('financial_transactions')->nullOnDelete();
            $table->foreignId('tax_rule_id')->nullable()->constrained('tax_rules')->nullOnDelete();
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->nullOnDelete();
            $table->string('transaction_type', 50);
            $table->string('jurisdiction', 100)->default('MM');
            $table->string('collected_by', 30)->default('platform');
            $table->decimal('taxable_base', 12, 2);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->string('status', 30)->default('accrued'); // accrued | partially_remitted | remitted | reversed
            $table->timestamps();

            $table->index(['status', 'jurisdiction'], 'tl_status_jur_idx');
        });

        Schema::create('tax_remittances', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 80)->unique();
            $table->string('jurisdiction', 100)->default('MM');
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_reference', 150)->nullable();
            $table->string('status', 30)->default('remitted');
            $table->foreignId('remitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('remitted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_remittance_items', function (Blueprint $table) {
            $table->foreignId('tax_remittance_id')->constrained('tax_remittances')->cascadeOnDelete();
            $table->foreignId('tax_liability_id')->unique()->constrained('tax_liabilities')->restrictOnDelete();

            $table->primary(['tax_remittance_id', 'tax_liability_id'], 'tri_pk');
        });

        Schema::create('settlement_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->nullable()->constrained('settlements')->nullOnDelete();
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->nullOnDelete();
            $table->foreignId('delivery_partner_id')->nullable()->constrained('delivery_partner_profiles')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('adjustment_type', 40); // tax_deduction | refund_clawback | manual_credit | manual_debit
            $table->decimal('amount', 12, 2);
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_adjustments');
        Schema::dropIfExists('tax_remittance_items');
        Schema::dropIfExists('tax_remittances');
        Schema::dropIfExists('tax_liabilities');
        Schema::dropIfExists('order_tax_details');
        Schema::dropIfExists('tax_rule_scopes');
        Schema::dropIfExists('tax_rules');
    }
};
