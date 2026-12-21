<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertising_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('currency', 10)->default('MMK');
            $table->unsignedInteger('duration_days')->default(7);
            $table->json('placement_eligibility')->nullable();
            $table->unsignedInteger('max_creatives')->default(1);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('advertising_placements', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 80)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('max_concurrent_ads')->default(5);
            $table->unsignedInteger('display_order')->default(0);
            $table->json('supported_dimensions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('advertisements', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('advertiser_type', 30)->default('restaurant');
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->nullOnDelete();
            $table->foreignId('business_partner_id')->nullable()->constrained('business_partners')->nullOnDelete();
            $table->foreignId('promotional_campaign_id')->nullable()->constrained('promotional_campaigns')->nullOnDelete();
            $table->foreignId('advertising_package_id')->nullable()->constrained('advertising_packages')->nullOnDelete();
            $table->foreignId('advertising_placement_id')->constrained('advertising_placements')->restrictOnDelete();
            $table->string('ad_type', 50)->default('homepage_banner');
            $table->boolean('is_house_ad')->default(false);
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('desktop_image', 255)->nullable();
            $table->string('mobile_image', 255)->nullable();
            $table->string('destination_url', 500)->nullable();
            $table->foreignId('target_restaurant_id')->nullable()->constrained('restaurant_profiles')->nullOnDelete();
            $table->foreignId('target_menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->decimal('price_snapshot', 12, 2)->default(0);
            $table->string('currency', 10)->default('MMK');
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('approval_status', 30)->default('draft');
            $table->string('publication_status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['advertising_placement_id', 'publication_status', 'starts_at', 'ends_at'], 'ad_place_pub_sched_idx');
            $table->index(['restaurant_profile_id', 'approval_status'], 'ad_rest_approval_idx');
        });

        Schema::create('advertisement_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 60)->unique();
            $table->foreignId('advertisement_id')->unique()->constrained('advertisements')->restrictOnDelete();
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

            $table->index(['status', 'restaurant_profile_id'], 'ad_inv_status_rest_idx');
        });

        Schema::create('advertisement_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advertisement_id')->constrained('advertisements')->cascadeOnDelete();
            $table->foreignId('advertising_placement_id')->nullable()->constrained('advertising_placements')->nullOnDelete();
            $table->string('event_type', 20); // impression | click
            $table->string('session_hash', 64)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['advertisement_id', 'event_type', 'created_at'], 'ad_evt_type_created_idx');
        });

        Schema::create('campaign_daily_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotional_campaign_id')->nullable()->constrained('promotional_campaigns')->cascadeOnDelete();
            $table->foreignId('advertisement_id')->nullable()->constrained('advertisements')->cascadeOnDelete();
            $table->date('stat_date');
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedInteger('eligible_orders')->default(0);
            $table->unsignedInteger('completed_orders')->default(0);
            $table->decimal('gmv', 12, 2)->default(0);
            $table->decimal('discount_spent', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['promotional_campaign_id', 'advertisement_id', 'stat_date'], 'cds_camp_ad_date_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_daily_statistics');
        Schema::dropIfExists('advertisement_events');
        Schema::dropIfExists('advertisement_invoices');
        Schema::dropIfExists('advertisements');
        Schema::dropIfExists('advertising_placements');
        Schema::dropIfExists('advertising_packages');
    }
};
