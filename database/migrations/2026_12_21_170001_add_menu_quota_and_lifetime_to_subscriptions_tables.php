<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->unsignedInteger('max_menu_items')->default(30)->after('max_branches');
            $table->boolean('is_lifetime')->default(false)->after('billing_cycle');
        });

        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->unsignedInteger('max_menu_items_snapshot')->default(30)->after('max_branches_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->dropColumn('max_menu_items_snapshot');
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['max_menu_items', 'is_lifetime']);
        });
    }
};
