<?php

use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\ServiceZone;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Delivery\RiderAssignmentService;
use App\Services\Location\CoverageService;
use App\Services\Subscription\SubscriptionBenefitService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class]);
});

it('enforces restaurant location verification, subscription coverage limits, effective radius, and ranking', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Coverage Kitchen',
        'slug' => 'coverage-kitchen',
        'phone' => '09111222333',
        'approval_status' => 'approved',
    ]);

    // Starter/Basic plan caps radius at 3 km
    $starter = SubscriptionPlan::where('slug', 'starter')->firstOrFail();
    $sub = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $starter->id,
        'status' => 'active',
        'max_branches_snapshot' => $starter->max_branches,
        'max_menu_items_snapshot' => $starter->max_menu_items,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'coverage-main',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.8050,
        'longitude' => 96.1500,
        'delivery_radius_km' => 10.00, // Requested 10 km, capped by starter 3 km & admin max
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'pending',
    ]);

    // Unverified branch is rejected by CoverageService and hidden from nearby search
    expect(fn () => app(CoverageService::class)->validateCoverage($branch, 16.8100, 96.1500, true))
        ->toThrow(InvalidArgumentException::class);

    $this->getJson(route('restaurants.nearby', ['lat' => 16.8100, 'lng' => 96.1500, 'radius_km' => 10]))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    // Admin verifies branch location & sets admin_max_radius_km = 6 km
    $this->actingAs($admin)
        ->patchJson(route('admin.branches.verify-location', $branch), [
            'location_verification_status' => 'verified',
        ])
        ->assertOk()
        ->assertJsonPath('data.location_verification_status', 'verified');

    $this->actingAs($admin)
        ->putJson(route('admin.branches.service-area', $branch), [
            'coverage_type' => 'radius',
            'requested_radius_km' => 10,
            'approved_radius_km' => 10,
            'admin_max_radius_km' => 6,
            'status' => 'approved',
        ])
        ->assertOk();

    // Effective radius = min(10, 6, starter=3) = 3 km
    expect(app(CoverageService::class)->effectiveRadiusKm($branch->refresh(), true))->toBe(3.0);

    // Upgrade to Pro (8 km) -> min(10, 6, 8) = 6 km (admin max still caps at 6 km)
    $sub->update(['status' => 'expired', 'ends_at' => now()->subMinute()]);
    $pro = SubscriptionPlan::where('slug', 'pro')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $pro->id,
        'status' => 'active',
        'max_branches_snapshot' => $pro->max_branches,
        'max_menu_items_snapshot' => $pro->max_menu_items,
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addMonth(),
    ]);

    expect(app(CoverageService::class)->effectiveRadiusKm($branch->refresh(), true))->toBe(6.0);

    // Nearby discovery returns branch with ranking_score and estimated_minutes
    $this->getJson(route('restaurants.nearby', ['lat' => 16.8100, 'lng' => 96.1500, 'radius_km' => 10, 'sort' => 'recommended']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.delivery_radius_km', 6);

    // Restaurant coverage endpoint shows subscription limit & branch effective radius
    $this->actingAs($owner)
        ->getJson(route('restaurant.coverage.show'))
        ->assertOk()
        ->assertJsonPath('data.subscription_max_radius_km', 8)
        ->assertJsonPath('data.branches.0.effective_radius_km', 6);

    // Subscription downgrade recalculates service area without error
    $proSub = app(SubscriptionBenefitService::class)->activeSubscription($restaurant);
    $proSub->update(['status' => 'expired', 'ends_at' => now()->subSecond()]);
    app(SubscriptionBenefitService::class)->handleSubscriptionDowngrade($restaurant->refresh());
    expect(app(CoverageService::class)->effectiveRadiusKm($branch->refresh(), true))->toBe(3.0);

    // Zone enforcement & area analytics
    $zone = ServiceZone::create([
        'name' => 'Downtown',
        'boundary' => [
            ['lat' => 16.79, 'lng' => 96.14],
            ['lat' => 16.82, 'lng' => 96.14],
            ['lat' => 16.82, 'lng' => 96.17],
            ['lat' => 16.79, 'lng' => 96.17],
        ],
        'base_delivery_fee' => 1500,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->putJson(route('admin.branches.delivery-zones', $branch), ['service_zone_ids' => [$zone->id]])
        ->assertOk();

    // Outside zone fails
    expect(fn () => app(CoverageService::class)->validateCoverage($branch->refresh(), 16.8300, 96.1500, true))
        ->toThrow(InvalidArgumentException::class);

    $this->actingAs($admin)
        ->getJson(route('admin.location.analytics'))
        ->assertOk()
        ->assertJsonStructure(['data' => ['orders_by_township', 'online_riders_count', 'total_completed_orders']]);

    // Analytics reflects live state changes rather than only the seeded baseline.
    $analyticsBefore = $this->actingAs($admin)->getJson(route('admin.location.analytics'))->assertOk();
    $riderUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);
    $rider = DeliveryPartnerProfile::create([
        'user_id' => $riderUser->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-ANALYTICS-1',
        'verification_status' => 'approved',
        'availability_status' => 'online',
        'current_latitude' => 16.805,
        'current_longitude' => 96.150,
        'location_updated_at' => now(),
    ]);
    $completedBefore = (int) $analyticsBefore->json('data.total_completed_orders');

    $analyticsOnline = $this->getJson(route('admin.location.analytics'))->assertOk();
    expect((int) $analyticsOnline->json('data.online_riders_count'))
        ->toBe((int) $analyticsBefore->json('data.online_riders_count') + 1);

    $order = Order::create([
        'order_number' => 'ORD-ANALYTICS-001',
        'customer_id' => User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')])->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 1500,
        'total_amount' => 11500,
        'commission_rate' => 15,
        'commission_amount' => 1500,
        'order_status' => 'accepted',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Analytics Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Yangon',
        'delivery_latitude' => 16.810,
        'delivery_longitude' => 96.155,
    ]);
    $order->update(['order_status' => 'completed']);
    expect((int) $this->getJson(route('admin.location.analytics'))->json('data.total_completed_orders'))
        ->toBe($completedBefore + 1);

    $rider->update(['availability_status' => 'offline']);
    expect((int) $this->getJson(route('admin.location.analytics'))->json('data.online_riders_count'))
        ->toBe((int) $analyticsBefore->json('data.online_riders_count'));
});

it('auto-offers delivery to nearest eligible online rider prioritized by branch proximity', function () {
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();
    $riderRole = Role::where('slug', 'delivery_partner')->firstOrFail();

    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);
    $nearRider = User::factory()->create(['role_id' => $riderRole->id]);
    $farRider = User::factory()->create(['role_id' => $riderRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Dispatch Kitchen',
        'slug' => 'dispatch-kitchen',
        'phone' => '09111222333',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Branch',
        'slug' => 'dispatch-branch',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.8050,
        'longitude' => 96.1500,
        'delivery_radius_km' => 5.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $nearPartner = DeliveryPartnerProfile::create([
        'user_id' => $nearRider->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-1001',
        'verification_status' => 'approved',
        'availability_status' => 'online',
        'current_latitude' => 16.8060,
        'current_longitude' => 96.1510,
        'location_updated_at' => now(),
    ]);

    DeliveryPartnerProfile::create([
        'user_id' => $farRider->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-1002',
        'verification_status' => 'approved',
        'availability_status' => 'online',
        'current_latitude' => 16.8350,
        'current_longitude' => 96.1700,
        'location_updated_at' => now(),
    ]);

    $order = Order::create([
        'order_number' => 'ORD-AUTO-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 1500,
        'total_amount' => 11500,
        'commission_rate' => 15.0,
        'commission_amount' => 1500,
        'order_status' => 'accepted',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Yangon',
        'delivery_latitude' => 16.8100,
        'delivery_longitude' => 96.1550,
    ]);

    $offer = app(RiderAssignmentService::class)->autoOfferNext($order);

    expect($offer)->not->toBeNull()
        ->and($offer->delivery_partner_id)->toBe($nearPartner->id)
        ->and($offer->status)->toBe('pending');
});
