<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_branches', function (Blueprint $table) {
            $table->string('landmark', 200)->nullable()->after('township');
            $table->string('location_verification_status', 30)->default('verified')->after('operating_status');
            $table->timestamp('location_verified_at')->nullable()->after('location_verification_status');
            $table->foreignId('location_verified_by')->nullable()->after('location_verified_at')->constrained('users')->nullOnDelete();
            $table->boolean('coverage_suspended')->default(false)->after('location_verified_by');
        });

        Schema::create('restaurant_delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_branch_id')->constrained('restaurant_branches')->cascadeOnDelete();
            $table->foreignId('service_zone_id')->constrained('service_zones')->cascadeOnDelete();
            $table->string('approval_status', 30)->default('pending');
            $table->boolean('is_active')->default(true);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['restaurant_branch_id', 'service_zone_id'], 'rdz_branch_zone_uniq');
        });

        Schema::create('restaurant_service_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_branch_id')->constrained('restaurant_branches')->cascadeOnDelete();
            $table->string('coverage_type', 30)->default('radius');
            $table->decimal('requested_radius_km', 5, 2)->default(5.00);
            $table->decimal('approved_radius_km', 5, 2)->nullable();
            $table->decimal('admin_max_radius_km', 5, 2)->nullable();
            $table->json('boundary_geojson')->nullable();
            $table->string('status', 30)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_features', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('value_type', 20)->default('string'); // boolean | integer | decimal | string
            $table->timestamps();
        });

        Schema::create('subscription_plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->foreignId('subscription_feature_id')->constrained('subscription_features')->cascadeOnDelete();
            $table->string('value', 100);
            $table->timestamps();

            $table->unique(['subscription_plan_id', 'subscription_feature_id'], 'spf_plan_feature_uniq');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('pickup_latitude', 10, 7)->nullable()->after('delivery_longitude');
            $table->decimal('pickup_longitude', 10, 7)->nullable()->after('pickup_latitude');
            $table->decimal('delivery_distance_km', 8, 2)->nullable()->after('pickup_longitude');
            $table->string('distance_method', 30)->nullable()->after('delivery_distance_km');
            $table->decimal('delivery_subsidy', 12, 2)->default(0)->after('delivery_fee');
            $table->unsignedInteger('estimated_delivery_minutes')->nullable()->after('distance_method');
            $table->foreignId('applied_pricing_rule_id')->nullable()->after('estimated_delivery_minutes')->constrained('delivery_fee_rules')->nullOnDelete();
            $table->decimal('coverage_radius_snapshot', 5, 2)->nullable()->after('applied_pricing_rule_id');
        });

        Schema::table('delivery_partner_profiles', function (Blueprint $table) {
            $table->decimal('location_accuracy', 8, 2)->nullable()->after('current_longitude');
            $table->decimal('heading', 6, 2)->nullable()->after('location_accuracy');
            $table->decimal('speed', 8, 2)->nullable()->after('heading');
        });

        Schema::create('rider_delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_partner_id')->constrained('delivery_partner_profiles')->cascadeOnDelete();
            $table->foreignId('service_zone_id')->constrained('service_zones')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['delivery_partner_id', 'service_zone_id'], 'rider_zone_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rider_delivery_zones');

        Schema::table('delivery_partner_profiles', function (Blueprint $table) {
            $table->dropColumn(['location_accuracy', 'heading', 'speed']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('applied_pricing_rule_id');
            $table->dropColumn([
                'pickup_latitude',
                'pickup_longitude',
                'delivery_distance_km',
                'distance_method',
                'delivery_subsidy',
                'estimated_delivery_minutes',
                'coverage_radius_snapshot',
            ]);
        });

        Schema::dropIfExists('subscription_plan_features');
        Schema::dropIfExists('subscription_features');
        Schema::dropIfExists('restaurant_service_areas');
        Schema::dropIfExists('restaurant_delivery_zones');

        Schema::table('restaurant_branches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_verified_by');
            $table->dropColumn([
                'landmark',
                'location_verification_status',
                'location_verified_at',
                'coverage_suspended',
            ]);
        });
    }
};
