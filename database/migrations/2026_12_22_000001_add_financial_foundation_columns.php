<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->default(15.00)->after('price');
            $table->unsignedInteger('max_menu_items')->nullable()->change();
            $table->boolean('analytics_enabled')->default(false)->after('is_active');
            $table->boolean('promotional_tools_enabled')->default(false)->after('analytics_enabled');
            $table->boolean('priority_support')->default(false)->after('promotional_tools_enabled');
        });

        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('max_menu_items_snapshot')->nullable()->change();
        });

        Schema::table('restaurant_profiles', function (Blueprint $table) {
            $table->decimal('commission_rate_override', 5, 2)->nullable()->after('commission_rate');
            $table->foreignId('commission_override_approved_by')->nullable()->after('commission_rate_override')->constrained('users')->nullOnDelete();
            $table->timestamp('commission_override_approved_at')->nullable()->after('commission_override_approved_by');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('subscription_plan_id')->nullable()->after('customer_address_id')->constrained('subscription_plans')->nullOnDelete();
            $table->decimal('restaurant_earning', 12, 2)->default(0)->after('commission_amount');
            $table->decimal('rider_earning', 12, 2)->default(0)->after('restaurant_earning');
            $table->decimal('delivery_margin', 12, 2)->default(0)->after('rider_earning');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_plan_id');
            $table->dropColumn(['restaurant_earning', 'rider_earning', 'delivery_margin']);
        });

        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('max_menu_items_snapshot')->nullable()->change();
        });

        Schema::table('restaurant_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('commission_override_approved_by');
            $table->dropColumn(['commission_rate_override', 'commission_override_approved_at']);
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn([
                'commission_rate',
                'analytics_enabled',
                'promotional_tools_enabled',
                'priority_support',
            ]);
        });
    }
};
