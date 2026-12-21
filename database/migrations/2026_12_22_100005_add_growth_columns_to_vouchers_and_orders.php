<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->foreignId('promotional_campaign_id')->nullable()->after('restaurant_profile_id')->constrained('promotional_campaigns')->nullOnDelete();
            $table->foreignId('sponsorship_contribution_id')->nullable()->after('promotional_campaign_id')->constrained('sponsorship_contributions')->nullOnDelete();
            $table->boolean('free_delivery')->default(false)->after('discount_value');
            $table->decimal('restaurant_share_pct', 5, 2)->default(0)->after('funded_by');
            $table->decimal('platform_share_pct', 5, 2)->default(100)->after('restaurant_share_pct');
            $table->decimal('sponsor_share_pct', 5, 2)->default(0)->after('platform_share_pct');
            $table->string('commission_base_mode', 30)->default('before_discount')->after('sponsor_share_pct');
            $table->boolean('is_stackable')->default(false)->after('commission_base_mode');
        });

        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->string('status', 20)->default('redeemed')->after('discount_amount');
            $table->decimal('restaurant_funded_amount', 12, 2)->default(0)->after('status');
            $table->decimal('platform_funded_amount', 12, 2)->default(0)->after('restaurant_funded_amount');
            $table->decimal('sponsor_funded_amount', 12, 2)->default(0)->after('platform_funded_amount');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('subscription_plan_id')->constrained('vouchers')->nullOnDelete();
            $table->foreignId('promotional_campaign_id')->nullable()->after('voucher_id')->constrained('promotional_campaigns')->nullOnDelete();
            $table->foreignId('collaboration_id')->nullable()->after('promotional_campaign_id')->constrained('collaborations')->nullOnDelete();
            $table->json('discount_funding_snapshot')->nullable()->after('discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropConstrainedForeignId('promotional_campaign_id');
            $table->dropConstrainedForeignId('collaboration_id');
            $table->dropColumn('discount_funding_snapshot');
        });

        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'restaurant_funded_amount',
                'platform_funded_amount',
                'sponsor_funded_amount',
            ]);
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotional_campaign_id');
            $table->dropConstrainedForeignId('sponsorship_contribution_id');
            $table->dropColumn([
                'free_delivery',
                'restaurant_share_pct',
                'platform_share_pct',
                'sponsor_share_pct',
                'commission_base_mode',
                'is_stackable',
            ]);
        });
    }
};
