<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->decimal('commission_rate_snapshot', 5, 2)->nullable()->after('max_menu_items_snapshot');
        });

        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('restaurant_profile_id')->constrained('restaurant_profiles')->restrictOnDelete();
            $table->foreignId('restaurant_subscription_id')->unique()->constrained('restaurant_subscriptions')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('billing_cycle', 20)->default('monthly');
            $table->string('status', 30)->default('pending');
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_reference', 150)->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['restaurant_profile_id', 'status'], 'sub_inv_rest_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_invoices');

        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->dropColumn('commission_rate_snapshot');
        });
    }
};
