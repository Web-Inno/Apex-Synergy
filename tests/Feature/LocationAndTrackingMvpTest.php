<?php

use App\Models\Delivery;
use App\Models\DeliveryLocation;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;

test('nearby branches endpoint filters by range, delivery radius, and approval/online status without sensitive fields', function () {
    $this->seed(SubscriptionPlanSeeder::class);
    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    $centerLat = 16.8000000;
    $centerLng = 96.1500000;

    $approvedOwner = User::factory()->create();
    $approvedRestaurant = RestaurantProfile::create([
        'user_id' => $approvedOwner->id,
        'name' => 'Approved Kitchen',
        'slug' => 'approved-kitchen',
        'phone' => '09111111111',
        'nrc_number' => '12/LaMaNa(N)111111',
        'business_document' => 'documents/restaurants/business/secret.pdf',
        'approval_status' => 'approved',
    ]);

    RestaurantSubscription::create([
        'restaurant_profile_id' => $approvedRestaurant->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    // Close (~0.55 km), online, approved -> SHOULD be included (1st)
    $nearBranch = RestaurantBranch::create([
        'restaurant_profile_id' => $approvedRestaurant->id,
        'name' => 'Near Branch',
        'slug' => 'near-branch',
        'phone' => '09111111112',
        'address' => 'Near Rd',
        'latitude' => 16.8050000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
        'business_document' => 'documents/branches/secret.pdf',
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    // Medium (~2.2 km), online, approved, radius 5 km -> SHOULD be included (2nd)
    $midBranch = RestaurantBranch::create([
        'restaurant_profile_id' => $approvedRestaurant->id,
        'name' => 'Mid Branch',
        'slug' => 'mid-branch',
        'phone' => '09111111113',
        'address' => 'Mid Rd',
        'latitude' => 16.8200000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    // Within 5km request (~3 km), BUT branch delivery_radius_km is only 1 km -> EXCLUDED
    RestaurantBranch::create([
        'restaurant_profile_id' => $approvedRestaurant->id,
        'name' => 'Short Radius Branch',
        'slug' => 'short-radius-branch',
        'phone' => '09111111114',
        'address' => 'Short Rd',
        'latitude' => 16.8270000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 1.00,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    // Offline branch -> EXCLUDED
    RestaurantBranch::create([
        'restaurant_profile_id' => $approvedRestaurant->id,
        'name' => 'Offline Branch',
        'slug' => 'offline-branch',
        'phone' => '09111111115',
        'address' => 'Offline Rd',
        'latitude' => 16.8010000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
        'approval_status' => 'approved',
        'operating_status' => 'offline',
    ]);

    // Far branch (~11 km) -> EXCLUDED
    RestaurantBranch::create([
        'restaurant_profile_id' => $approvedRestaurant->id,
        'name' => 'Far Branch',
        'slug' => 'far-branch',
        'phone' => '09111111116',
        'address' => 'Far Rd',
        'latitude' => 16.9000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 20.00,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    // Pending parent restaurant -> EXCLUDED
    $pendingOwner = User::factory()->create();
    $pendingRestaurant = RestaurantProfile::create([
        'user_id' => $pendingOwner->id,
        'name' => 'Pending Kitchen',
        'slug' => 'pending-kitchen',
        'phone' => '09222222222',
        'approval_status' => 'pending',
    ]);
    RestaurantBranch::create([
        'restaurant_profile_id' => $pendingRestaurant->id,
        'name' => 'Pending Parent Branch',
        'slug' => 'pending-parent-branch',
        'phone' => '09222222223',
        'address' => 'Pending Rd',
        'latitude' => 16.8010000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $response = $this->getJson(route('restaurants.nearby', [
        'lat' => $centerLat,
        'lng' => $centerLng,
        'radius_km' => 5,
    ]));

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.count', 2)
        ->assertJsonPath('data.0.id', $nearBranch->id)
        ->assertJsonPath('data.1.id', $midBranch->id);

    $first = $response->json('data.0');
    expect($first['distance_km'])->toBeLessThan($response->json('data.1.distance_km'))
        ->and($first)->not->toHaveKey('business_document')
        ->and($first)->not->toHaveKey('approval_status')
        ->and($first)->not->toHaveKey('approved_by')
        ->and($first['restaurant'])->not->toHaveKey('nrc_number')
        ->and($first['restaurant'])->not->toHaveKey('business_document');
});

test('saves a first GPS fix even when accuracy is too low for rider dispatch', function () {
    $this->seed(RolePermissionSeeder::class);
    $rider = User::factory()->create([
        'role_id' => Role::where('slug', 'delivery_partner')->value('id'),
    ]);
    $profile = DeliveryPartnerProfile::create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $this->actingAs($rider)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8035000,
            'longitude' => 96.1365000,
            'accuracy_meters' => 1250,
            'recorded_at' => now()->toIso8601String(),
        ])
        ->assertOk()
        ->assertJsonPath('dispatch_eligible', false);

    expect((float) $profile->fresh()->current_latitude)->toBe(16.8035)
        ->and((float) $profile->fresh()->current_longitude)->toBe(96.1365)
        ->and((float) $profile->fresh()->location_accuracy)->toBe(1250.0)
        ->and($profile->fresh()->location_updated_at)->not->toBeNull();
});

test('delivery partner location update overwrites hot state and distance-throttles breadcrumbs', function () {
    $this->seed(RolePermissionSeeder::class);

    $bikerRole = Role::where('slug', 'delivery_partner')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $biker = User::factory()->create(['role_id' => $bikerRole->id]);
    $profile = DeliveryPartnerProfile::create([
        'user_id' => $biker->id,
        'vehicle_type' => 'motorcycle',
        'nrc_number' => '12/MaYaKa(N)999999',
        'verification_status' => 'approved',
        'availability_status' => 'busy',
    ]);

    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $otherCustomer = User::factory()->create(['role_id' => $customerRole->id]);
    $otherBiker = User::factory()->create(['role_id' => $bikerRole->id]);
    DeliveryPartnerProfile::create([
        'user_id' => $otherBiker->id,
        'vehicle_type' => 'bicycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Track Kitchen',
        'slug' => 'track-kitchen',
        'phone' => '09555111222',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Track Branch',
        'slug' => 'track-branch',
        'phone' => '09555111223',
        'address' => 'Track Rd',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $order = Order::create([
        'order_number' => 'ORD-TRK-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 5000,
        'delivery_fee' => 2000,
        'total_amount' => 7000,
        'commission_rate' => 15,
        'commission_amount' => 750,
        'recipient_name' => 'Track Customer',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'Yangon',
    ]);
    Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-001',
        'delivery_partner_id' => $profile->id,
        'status' => 'on_the_way',
    ]);

    // First point -> recorded
    $this->actingAs($biker)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8000000,
            'longitude' => 96.1500000,
            'tracking_code' => 'TRK-001',
        ])
        ->assertOk()
        ->assertJsonPath('breadcrumb_recorded', true);

    // Another biker cannot spoof breadcrumbs for this tracking token
    $this->actingAs($otherBiker)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8050000,
            'longitude' => 96.1550000,
            'tracking_code' => 'TRK-001',
        ])
        ->assertForbidden();

    // Tiny move (~1 meter) -> hot state updated, breadcrumb skipped
    $this->actingAs($biker)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8000090,
            'longitude' => 96.1500000,
            'tracking_code' => 'TRK-001',
        ])
        ->assertOk()
        ->assertJsonPath('breadcrumb_recorded', false);

    // Real move (~110 meters) -> recorded
    $this->actingAs($biker)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8010000,
            'longitude' => 96.1500000,
            'tracking_code' => 'TRK-001',
        ])
        ->assertOk()
        ->assertJsonPath('breadcrumb_recorded', true);

    expect(DeliveryLocation::where('tracking_code', 'TRK-001')->count())->toBe(2);

    $profile->refresh();
    expect((float) $profile->current_latitude)->toBe(16.801)
        ->and($profile->location_updated_at)->not->toBeNull();

    // Order customer can poll tracking trail without sensitive biker data
    $tracking = $this->actingAs($customer)
        ->getJson(route('tracking.show', 'TRK-001'))
        ->assertOk()
        ->assertJsonPath('tracking_code', 'TRK-001')
        ->assertJsonCount(2, 'route');

    expect($tracking->json('partner'))->not->toHaveKey('nrc_number')
        ->and($tracking->json('partner'))->not->toHaveKey('identity_document');

    // Unrelated customer cannot view another customer's tracking trail
    $this->actingAs($otherCustomer)
        ->getJson(route('tracking.show', 'TRK-001'))
        ->assertForbidden();

    // Non-biker cannot push location
    $this->actingAs($customer)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8000000,
            'longitude' => 96.1500000,
        ])
        ->assertForbidden();

    // Unknown tracking code returns 404
    $this->actingAs($customer)
        ->getJson(route('tracking.show', 'UNKNOWN'))
        ->assertNotFound();
});

test('location updates enforce rider approval, online status, and terminal delivery privacy', function () {
    $this->seed(RolePermissionSeeder::class);

    $bikerRole = Role::where('slug', 'delivery_partner')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $pendingBiker = User::factory()->create(['role_id' => $bikerRole->id]);
    DeliveryPartnerProfile::create([
        'user_id' => $pendingBiker->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'pending',
        'availability_status' => 'available',
    ]);

    $this->actingAs($pendingBiker)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.805,
            'longitude' => 96.150,
        ])
        ->assertForbidden();

    $approvedBiker = User::factory()->create(['role_id' => $bikerRole->id]);
    $approvedProfile = DeliveryPartnerProfile::create([
        'user_id' => $approvedBiker->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'offline',
    ]);

    // Offline rider without active delivery cannot push location
    $this->actingAs($approvedBiker)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.805,
            'longitude' => 96.150,
        ])
        ->assertStatus(422);

    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Privacy Kitchen',
        'slug' => 'privacy-kitchen',
        'phone' => '09555000111',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Privacy Branch',
        'slug' => 'privacy-branch',
        'phone' => '09555000112',
        'address' => 'Privacy Rd',
        'latitude' => 16.800,
        'longitude' => 96.150,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $order = Order::create([
        'order_number' => 'ORD-PRIV-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 5000,
        'delivery_fee' => 1500,
        'total_amount' => 6500,
        'commission_rate' => 15,
        'commission_amount' => 750,
        'recipient_name' => 'Privacy Customer',
        'recipient_phone' => '09123456789',
        'delivery_address' => 'Secret Street 12',
        'delivery_latitude' => 16.810,
        'delivery_longitude' => 96.155,
    ]);
    $delivery = Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-PRIV-001',
        'delivery_partner_id' => $approvedProfile->id,
        'status' => 'delivered',
        'delivered_at' => now(),
    ]);

    $approvedProfile->forceFill([
        'current_latitude' => 16.822,
        'current_longitude' => 96.162,
        'location_updated_at' => now(),
    ])->save();

    // Terminal delivery must not expose live rider coordinates
    $this->actingAs($customer)
        ->getJson(route('orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('is_live', false)
        ->assertJsonPath('partner.current_latitude', null)
        ->assertJsonPath('partner.current_longitude', null)
        ->assertJsonPath('partner.location_updated_at', null);

    // Cannot record new GPS points onto a completed delivery
    $this->actingAs($approvedBiker)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.825,
            'longitude' => 96.165,
            'tracking_code' => $delivery->tracking_token,
        ])
        ->assertStatus(422);
});

test('admin delivery monitoring endpoint requires orders.track permission and omits sensitive pii', function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $bikerRole = Role::where('slug', 'delivery_partner')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $biker = User::factory()->create(['role_id' => $bikerRole->id]);
    $bikerProfile = DeliveryPartnerProfile::create([
        'user_id' => $biker->id,
        'vehicle_type' => 'motorcycle',
        'nrc_number' => '12/KaMaYa(N)888888',
        'identity_document' => 'documents/bikers/secret-id.png',
        'verification_status' => 'approved',
        'availability_status' => 'busy',
        'current_latitude' => 16.812,
        'current_longitude' => 96.152,
        'location_updated_at' => now(),
    ]);

    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Monitor Kitchen',
        'slug' => 'monitor-kitchen',
        'phone' => '09555999000',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Monitor Branch',
        'slug' => 'monitor-branch',
        'phone' => '09555999001',
        'address' => 'Monitor Rd',
        'latitude' => 16.805,
        'longitude' => 96.150,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $order = Order::create([
        'order_number' => 'ORD-MON-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 4000,
        'delivery_fee' => 1000,
        'total_amount' => 5000,
        'commission_rate' => 15,
        'commission_amount' => 600,
        'recipient_name' => 'Monitor Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Private Home Address',
        'delivery_latitude' => 16.815,
        'delivery_longitude' => 96.158,
    ]);
    Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-MON-001',
        'delivery_partner_id' => $bikerProfile->id,
        'status' => 'on_the_way',
        'assigned_at' => now(),
    ]);

    $this->actingAs($customer)
        ->getJson(route('admin.deliveries.active'))
        ->assertForbidden();

    $res = $this->actingAs($admin)
        ->getJson(route('admin.deliveries.active'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.tracking_code', 'TRK-MON-001')
        ->assertJsonPath('data.0.partner.is_stale', false);

    $item = $res->json('data.0');
    expect($item['order'])->not->toHaveKey('recipient_phone')
        ->and($item['order'])->not->toHaveKey('delivery_address')
        ->and($item['partner'])->not->toHaveKey('nrc_number')
        ->and($item['partner'])->not->toHaveKey('identity_document');

    $this->actingAs($admin)
        ->get(route('admin.deliveries.monitor'))
        ->assertOk()
        ->assertSee('Active Delivery Monitoring');
});
