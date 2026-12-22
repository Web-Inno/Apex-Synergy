<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->string('upgrade_type', 30)->default('standard_stacking')->after('status');
            $table->foreignId('previous_subscription_id')
                ->nullable()
                ->after('subscription_plan_id')
                ->constrained('restaurant_subscriptions')
                ->nullOnDelete();
            $table->foreignId('previous_plan_id')
                ->nullable()
                ->after('previous_subscription_id')
                ->constrained('subscription_plans')
                ->nullOnDelete();
            $table->decimal('proration_credit_amount', 12, 2)->default(0)->after('commission_rate_snapshot');
            $table->string('upgrade_reference', 64)->nullable()->after('proration_credit_amount');
            $table->timestamp('superseded_at')->nullable()->after('ends_at');

            $table->index('upgrade_reference', 'restaurant_sub_upgrade_ref_idx');
        });

        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->foreignId('previous_subscription_id')
                ->nullable()
                ->after('restaurant_subscription_id')
                ->constrained('restaurant_subscriptions')
                ->nullOnDelete();
            $table->foreignId('previous_plan_id')
                ->nullable()
                ->after('previous_subscription_id')
                ->constrained('subscription_plans')
                ->nullOnDelete();
            $table->decimal('original_plan_amount', 12, 2)->nullable()->after('amount');
            $table->decimal('remaining_unused_value', 12, 2)->default(0)->after('original_plan_amount');
            $table->decimal('proration_credit_amount', 12, 2)->default(0)->after('remaining_unused_value');
            $table->string('upgrade_type', 30)->default('standard_stacking')->after('billing_cycle');
            $table->string('upgrade_reference', 64)->nullable()->after('upgrade_type');

            $table->index('upgrade_reference', 'sub_inv_upgrade_ref_idx');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->dropIndex('sub_inv_upgrade_ref_idx');
            $table->dropConstrainedForeignId('previous_plan_id');
            $table->dropConstrainedForeignId('previous_subscription_id');
            $table->dropColumn([
                'original_plan_amount',
                'remaining_unused_value',
                'proration_credit_amount',
                'upgrade_type',
                'upgrade_reference',
            ]);
        });

        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->dropIndex('restaurant_sub_upgrade_ref_idx');
            $table->dropConstrainedForeignId('previous_plan_id');
            $table->dropConstrainedForeignId('previous_subscription_id');
            $table->dropColumn([
                'upgrade_type',
                'proration_credit_amount',
                'upgrade_reference',
                'superseded_at',
            ]);
        });
    }
};
