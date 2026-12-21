<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsorship_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->decimal('default_contribution', 12, 2)->default(0);
            $table->string('currency', 10)->default('MMK');
            $table->json('benefits')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('sponsorships', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 60)->unique();
            $table->string('sponsor_type', 30)->default('business_partner'); // restaurant | business_partner
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->nullOnDelete();
            $table->foreignId('business_partner_id')->nullable()->constrained('business_partners')->nullOnDelete();
            $table->foreignId('promotional_campaign_id')->nullable()->constrained('promotional_campaigns')->nullOnDelete();
            $table->foreignId('sponsorship_package_id')->nullable()->constrained('sponsorship_packages')->nullOnDelete();
            $table->string('title', 180);
            $table->string('sponsorship_type', 50)->default('campaign');
            $table->decimal('agreed_contribution', 12, 2);
            $table->decimal('service_fee_amount', 12, 2)->default(0);
            $table->decimal('restricted_funding_amount', 12, 2)->default(0);
            $table->string('currency', 10)->default('MMK');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('deliverables')->nullable();
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('approval_status', 30)->default('draft');
            $table->string('status', 30)->default('draft');
            $table->string('agreement_reference', 80)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'payment_status', 'starts_at', 'ends_at'], 'sp_status_pay_sched_idx');
        });

        Schema::create('sponsorship_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsorship_id')->constrained('sponsorships')->cascadeOnDelete();
            $table->foreignId('promotional_campaign_id')->nullable()->constrained('promotional_campaigns')->nullOnDelete();
            $table->string('purpose', 50)->default('customer_discounts');
            $table->decimal('committed_amount', 12, 2);
            $table->decimal('received_amount', 12, 2)->default(0);
            $table->decimal('reserved_amount', 12, 2)->default(0);
            $table->decimal('consumed_amount', 12, 2)->default(0);
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->string('status', 30)->default('committed');
            $table->timestamps();

            $table->index(['promotional_campaign_id', 'purpose', 'status'], 'sc_camp_purpose_status_idx');
        });

        Schema::create('sponsorship_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 60)->unique();
            $table->foreignId('sponsorship_id')->unique()->constrained('sponsorships')->restrictOnDelete();
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->nullOnDelete();
            $table->foreignId('business_partner_id')->nullable()->constrained('business_partners')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('MMK');
            $table->string('status', 30)->default('pending');
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_reference', 150)->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsorship_invoices');
        Schema::dropIfExists('sponsorship_contributions');
        Schema::dropIfExists('sponsorships');
        Schema::dropIfExists('sponsorship_packages');
    }
};
