<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->unsignedInteger('per_user_limit')->nullable()->default(1)->change();
            $table->unsignedInteger('claim_limit')->nullable()->after('per_user_limit');
            $table->unsignedInteger('per_customer_claim_limit')->nullable()->default(1)->after('claim_limit');
            $table->boolean('allow_multiple_customers')->default(true)->after('per_customer_claim_limit');
            $table->boolean('requires_claim')->default(false)->after('allow_multiple_customers');
            $table->boolean('is_revoked')->default(false)->after('is_active');
            $table->json('allowed_payment_methods')->nullable()->after('is_revoked');
        });

        Schema::create('voucher_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('claimed_at')->useCurrent();
            $table->string('status', 30)->default('active'); // active | revoked
            $table->timestamps();

            $table->unique(['voucher_id', 'customer_id'], 'voucher_claims_voucher_customer_unique');
            $table->index(['voucher_id', 'status']);
            $table->index(['customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_claims');

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn([
                'claim_limit',
                'per_customer_claim_limit',
                'allow_multiple_customers',
                'requires_claim',
                'is_revoked',
                'allowed_payment_methods',
            ]);
        });
    }
};
