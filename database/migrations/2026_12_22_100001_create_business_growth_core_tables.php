<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('partner_type', 40)->default('corporate');
            $table->string('contact_person', 150)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->text('address')->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['partner_type', 'verification_status', 'is_active'], 'bp_type_ver_active_idx');
        });

        Schema::create('promotional_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('code', 60)->unique();
            $table->text('description')->nullable();
            $table->string('campaign_type', 50)->default('seasonal');
            $table->string('banner_image', 255)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->decimal('budget', 12, 2)->default(0);
            $table->decimal('reserved_budget', 12, 2)->default(0);
            $table->decimal('consumed_budget', 12, 2)->default(0);
            $table->string('currency', 10)->default('MMK');
            $table->string('funding_source', 40)->default('platform');
            $table->json('eligibility_rules')->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'starts_at', 'ends_at'], 'pc_status_schedule_idx');
        });

        Schema::create('campaign_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotional_campaign_id')->constrained('promotional_campaigns')->cascadeOnDelete();
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->cascadeOnDelete();
            $table->foreignId('business_partner_id')->nullable()->constrained('business_partners')->cascadeOnDelete();
            $table->string('participant_role', 40)->default('merchant');
            $table->string('status', 30)->default('invited');
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['promotional_campaign_id', 'restaurant_profile_id'], 'cp_campaign_rest_uniq');
            $table->index(['promotional_campaign_id', 'status'], 'cp_campaign_status_idx');
        });

        Schema::create('campaign_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotional_campaign_id')->constrained('promotional_campaigns')->cascadeOnDelete();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->string('funding_mode', 30)->default('platform');
            $table->decimal('restaurant_share_pct', 5, 2)->default(0);
            $table->decimal('platform_share_pct', 5, 2)->default(100);
            $table->decimal('sponsor_share_pct', 5, 2)->default(0);
            $table->decimal('allocated_budget', 12, 2)->nullable();
            $table->decimal('consumed_budget', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['promotional_campaign_id', 'voucher_id'], 'cv_campaign_voucher_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_vouchers');
        Schema::dropIfExists('campaign_participants');
        Schema::dropIfExists('promotional_campaigns');
        Schema::dropIfExists('business_partners');
    }
};
