<?php

use App\Models\Delivery;
use App\Models\DeliveryFeeRule;
use App\Models\DeliveryLocation;
use App\Models\DeliveryPartnerProfile;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\ServiceZone;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\DeliveryEarningService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;

function setupPricingAndEarningsContext(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Zone Kitchen',
        'slug' => 'zone-kitchen',
        'phone' => '09500333444',
        'approval_status' => 'approved',
    ]);

    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Zone Branch',
        'slug' => 'zone-branch',
        'phone' => '09500333445',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 10.00,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Mains',
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Zone Rice',
        'base_price' => 5000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    return compact('customer', 'owner', 'bikerUser', 'restaurant', 'branch', 'item', 'partner');
}

test('customer fee uses active service zone distance rules, handles overlaps, and rejects inactive or missing rules', function () {
    $ctx = setupPricingAndEarningsContext();

    // Inactive zone is ignored; out-of-zone address is rejected when an active zone exists
    ServiceZone::create([
        'name' => 'Inactive Zone',
        'boundary' => ['min_lat' => 16.70, 'max_lat' => 16.90, 'min_lng' => 96.10, 'max_lng' => 96.25],
        'base_delivery_fee' => 1000,
        'is_active' => false,
    ]);

    $activeZone = ServiceZone::create([
        'name' => 'Downtown Polygon',
        'boundary' => [
            [16.78, 96.13],
            [16.78, 96.18],
            [16.84, 96.18],
            [16.84, 96.13],
        ],
        'base_delivery_fee' => 1500,
        'is_active' => true,
    ]);

    // Overlapping rules: broad 0-5 km (2500) vs specific 1-3 km (1800) + inactive 1-2 km (999)
    DeliveryFeeRule::create([
        'service_zone_id' => $activeZone->id,
        'minimum_distance_km' => 0.00,
        'maximum_distance_km' => 5.00,
        'fee' => 2500.00,
        'is_active' => true,
    ]);
    DeliveryFeeRule::create([
        'service_zone_id' => $activeZone->id,
        'minimum_distance_km' => 1.00,
        'maximum_distance_km' => 3.00,
        'fee' => 1800.00,
        'is_active' => true,
    ]);
    DeliveryFeeRule::create([
        'service_zone_id' => $activeZone->id,
        'minimum_distance_km' => 1.00,
        'maximum_distance_km' => 2.00,
        'fee' => 999.00,
        'is_active' => false,
    ]);

    $this->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $ctx['item']->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    // Outside active polygon (even within branch 10km radius) -> 422
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Outside Zone',
            'delivery_latitude' => 16.8600,
            'delivery_longitude' => 96.1500,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertUnprocessable();

    // Inside polygon at ~3.33 km (no rule covers > 5km? Wait: 16.835 -> ~3.89km, let's test 16.85? No 16.84 is edge, test inside 1.5km -> ~1.11km)
    // Wait: test missing rule gap by using 16.849? Let's expand polygon north to 16.86 and test 16.85 (~5.56 km > max 5km) -> 422
    $activeZone->update([
        'boundary' => [
            [16.78, 96.13],
            [16.78, 96.18],
            [16.86, 96.18],
            [16.86, 96.13],
        ],
    ]);

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Gap Distance',
            'delivery_latitude' => 16.8500, // ~5.56 km > 5.00 km max rule
            'delivery_longitude' => 96.1500,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertUnprocessable();

    // ~1.11 km inside polygon matches specific 1-3 km active rule (1800), not 2500 or inactive 999
    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'In Zone',
            'delivery_latitude' => 16.8100,
            'delivery_longitude' => 96.1500,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertCreated();

    expect((float) $orderRes->json('data.delivery_fee'))->toBe(1800.0);
});

test('partner earnings use pickup-to-dropoff gps breadcrumbs, filter spikes, and settle idempotently', function () {
    $ctx = setupPricingAndEarningsContext();

    config()->set('delivery.partner_compensation.base_earning', 1000.0);
    config()->set('delivery.partner_compensation.per_km_rate', 500.0);
    config()->set('delivery.partner_compensation.minimum_payout', 1500.0);

    $order = Order::create([
        'order_number' => 'ORD-EARN-001',
        'customer_id' => $ctx['customer']->id,
        'restaurant_branch_id' => $ctx['branch']->id,
        'subtotal' => 5000,
        'delivery_fee' => 4500, // Distinct from partner earning!
        'total_amount' => 9500,
        'commission_rate' => 15,
        'commission_amount' => 750,
        'order_status' => 'on_the_way',
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'pending',
        'recipient_name' => 'Alice',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
        'delivery_latitude' => 16.8100000,
        'delivery_longitude' => 96.1500000,
        'placed_at' => now()->subMinutes(25),
    ]);

    $pickedUpAt = now()->subMinutes(10);

    $delivery = Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-EARN-GPS-001',
        'delivery_partner_id' => $ctx['partner']->id,
        'status' => 'on_the_way',
        'delivery_earning' => 0,
        'cash_collected' => 9500,
        'assigned_at' => now()->subMinutes(20),
        'accepted_at' => now()->subMinutes(18),
        'picked_up_at' => $pickedUpAt,
    ]);

    // Pre-pickup breadcrumb (must be excluded from pickup-to-dropoff segment)
    DeliveryLocation::create([
        'delivery_partner_profile_id' => $ctx['partner']->id,
        'tracking_code' => $delivery->tracking_token,
        'latitude' => 16.7500000,
        'longitude' => 96.1500000,
        'recorded_at' => now()->subMinutes(15),
    ]);

    // Pickup -> midpoint -> dropoff (~2.22 km total) + duplicate + implausible teleport spike
    DeliveryLocation::create([
        'delivery_partner_profile_id' => $ctx['partner']->id,
        'tracking_code' => $delivery->tracking_token,
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'recorded_at' => $pickedUpAt->copy()->addMinute(),
    ]);
    DeliveryLocation::create([
        'delivery_partner_profile_id' => $ctx['partner']->id,
        'tracking_code' => $delivery->tracking_token,
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'recorded_at' => $pickedUpAt->copy()->addMinutes(2),
    ]);
    // Implausible spike (100+ km away in 10 seconds -> skipped)
    DeliveryLocation::create([
        'delivery_partner_profile_id' => $ctx['partner']->id,
        'tracking_code' => $delivery->tracking_token,
        'latitude' => 18.0000000,
        'longitude' => 96.1500000,
        'recorded_at' => $pickedUpAt->copy()->addMinutes(2)->addSeconds(10),
    ]);
    DeliveryLocation::create([
        'delivery_partner_profile_id' => $ctx['partner']->id,
        'tracking_code' => $delivery->tracking_token,
        'latitude' => 16.8200000,
        'longitude' => 96.1500000,
        'recorded_at' => $pickedUpAt->copy()->addMinutes(5),
    ]);

    $this->actingAs($ctx['bikerUser'])
        ->patchJson(route('delivery.deliveries.status', $delivery), ['status' => 'delivered', 'cash_collected' => 9500])
        ->assertOk();

    $delivery->refresh();
    expect($delivery->distance_source)->toBe(DeliveryEarningService::SOURCE_GPS_BREADCRUMBS)
        ->and((float) $delivery->distance_km)->toBeGreaterThan(2.0)->toBeLessThan(2.5)
        ->and((float) $delivery->delivery_earning)->not->toBe(4500.0)
        ->and($delivery->earning_settled_at)->not->toBeNull();

    $settledEarning = (float) $delivery->delivery_earning;

    // Adding more breadcrumbs or retrying settlement cannot change settled payout
    DeliveryLocation::create([
        'delivery_partner_profile_id' => $ctx['partner']->id,
        'tracking_code' => $delivery->tracking_token,
        'latitude' => 16.8900000,
        'longitude' => 96.1500000,
        'recorded_at' => now(),
    ]);

    $this->actingAs($ctx['bikerUser'])
        ->patchJson(route('delivery.deliveries.status', $delivery), ['status' => 'delivered'])
        ->assertStatus(422);

    expect((float) $delivery->refresh()->delivery_earning)->toBe($settledEarning);

    $earningsRes = $this->actingAs($ctx['bikerUser'])
        ->getJson(route('delivery.earnings'))
        ->assertOk()
        ->assertJsonPath('data.completed_deliveries', 1);

    expect((float) $earningsRes->json('data.total_earnings'))->toBe($settledEarning);
});

test('missing gps breadcrumbs fall back to branch-to-customer estimate and minimum payout floor', function () {
    $ctx = setupPricingAndEarningsContext();

    config()->set('delivery.partner_compensation.base_earning', 1200.0);
    config()->set('delivery.partner_compensation.per_km_rate', 350.0);
    config()->set('delivery.partner_compensation.minimum_payout', 1500.0);

    $order = Order::create([
        'order_number' => 'ORD-EARN-FB-001',
        'customer_id' => $ctx['customer']->id,
        'restaurant_branch_id' => $ctx['branch']->id,
        'subtotal' => 5000,
        'delivery_fee' => 3000,
        'total_amount' => 8000,
        'commission_rate' => 15,
        'commission_amount' => 750,
        'order_status' => 'on_the_way',
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'pending',
        'recipient_name' => 'Bob',
        'recipient_phone' => '09111222444',
        'delivery_address' => 'Yangon',
        'delivery_latitude' => 16.8020000, // ~0.22 km -> 1200 + 77 = 1277 < 1500 min payout!
        'delivery_longitude' => 96.1500000,
        'placed_at' => now()->subMinutes(20),
    ]);

    $delivery = Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-EARN-FB-001',
        'delivery_partner_id' => $ctx['partner']->id,
        'status' => 'on_the_way',
        'delivery_earning' => 0,
        'cash_collected' => 8000,
        'assigned_at' => now()->subMinutes(15),
        'picked_up_at' => now()->subMinutes(8),
    ]);

    $this->actingAs($ctx['bikerUser'])
        ->patchJson(route('delivery.deliveries.status', $delivery), ['status' => 'delivered', 'cash_collected' => 8000])
        ->assertOk();

    $delivery->refresh();
    expect($delivery->distance_source)->toBe(DeliveryEarningService::SOURCE_STRAIGHT_LINE_ESTIMATE)
        ->and((float) $delivery->distance_km)->toBeGreaterThan(0.1)->toBeLessThan(0.5)
        ->and((float) $delivery->delivery_earning)->toBe(1500.0);
});
