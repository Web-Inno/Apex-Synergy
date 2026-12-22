<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->string('refund_type', 30)->default('general')->after('status');
            $table->foreignId('order_item_id')->nullable()->after('refund_type')->constrained('order_items')->nullOnDelete();
            $table->unsignedInteger('quantity')->nullable()->after('order_item_id');
            $table->decimal('tax_refund_amount', 12, 2)->default(0)->after('amount');
            $table->decimal('restaurant_adjustment_amount', 12, 2)->default(0)->after('tax_refund_amount');
            $table->decimal('commission_adjustment_amount', 12, 2)->default(0)->after('restaurant_adjustment_amount');
            $table->json('allocation_snapshot')->nullable()->after('commission_adjustment_amount');
            $table->foreignId('requested_by')->nullable()->after('processed_by')->constrained('users')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('refunded_quantity')->default(0)->after('quantity');
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->timestamp('cash_collected_recorded_at')->nullable()->after('cash_collected');
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn('cash_collected_recorded_at');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('refunded_quantity');
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_item_id');
            $table->dropConstrainedForeignId('requested_by');
            $table->dropColumn([
                'refund_type',
                'quantity',
                'tax_refund_amount',
                'restaurant_adjustment_amount',
                'commission_adjustment_amount',
                'allocation_snapshot',
            ]);
        });
    }
};
