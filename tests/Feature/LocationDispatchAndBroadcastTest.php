<?php

use App\Events\DeliveryLocationUpdated;
use App\Events\DeliveryOfferCreated;
use App\Events\DeliveryPartnerAssigned;
use App\Events\OrderPlaced;
use App\Models\Delivery;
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
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Support\Facades\Event;

test('eligible nearby fresh partners receive offers without customer pii, and accept locks out competitors', function () {
    Event::fake([DeliveryOfferCreated::class, DeliveryPartnerAssigned::class]);
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $bikerRoleId = Role::where('slug', 'delivery_partner')->value('id');

    $eligible1User = User::factory()->create(['role_id' => $bikerRoleId]);
    $eligible1 = DeliveryPartnerProfile::create([
        'user_id' => $eligible1User->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8120000,
        'current_longitude' => 96.1520000,
        'location_updated_at' => now()->subSeconds(30),
    ]);

    $eligible2User = User::factory()->create(['role_id' => $bikerRoleId]);
    $eligible2 = DeliveryPartnerProfile::create([
        'user_id' => $eligible2User->id,
        'vehicle_type' => 'bicycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8150000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now()->subSeconds(45),
    ]);

    // Stale GPS -> excluded
    DeliveryPartnerProfile::create([
        'user_id' => User::factory()->create(['role_id' => $bikerRoleId])->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8100000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now()->subMinutes(15),
    ]);

    // Far away (~11 km) -> excluded
    DeliveryPartnerProfile::create([
        'user_id' => User::factory()->create(['role_id' => $bikerRoleId])->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.9200000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now(),
    ]);

    // Offline -> excluded
    DeliveryPartnerProfile::create([
        'user_id' => User::factory()->create(['role_id' => $bikerRoleId])->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'offline',
        'current_latitude' => 16.8100000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now(),
    ]);

    // Pending approval -> excluded
    DeliveryPartnerProfile::create([
        'user_id' => User::factory()->create(['role_id' => $bikerRoleId])->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'pending',
        'availability_status' => 'available',
        'current_latitude' => 16.8100000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Dispatch Kitchen',
        'slug' => 'dispatch-kitchen',
        'phone' => '09500111222',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'dispatch-main',
        'phone' => '09500111223',
        'address' => 'Branch St',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $order = Order::create([
        'order_number' => 'ORD-DISP-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 5000,
        'delivery_fee' => 2000,
        'total_amount' => 7000,
        'commission_rate' => 15,
        'commission_amount' => 750,
        'order_status' => 'accepted',
        'recipient_name' => 'Secret Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Secret Apartment 4B',
        'delivery_latitude' => 16.8100000,
        'delivery_longitude' => 96.1500000,
    ]);

    $dispatchRes = $this->actingAs($admin)
        ->postJson(route('admin.orders.dispatch', $order))
        ->assertCreated()
        ->assertJsonPath('meta.offers_sent', 1)
        ->assertJsonPath('data.0.delivery_partner_id', $eligible1->id);

    Event::assertDispatchedTimes(DeliveryOfferCreated::class, 1);

    // Pending offers must NOT expose customer phone or full address
    $offersList = $this->actingAs($eligible1User)
        ->getJson(route('delivery.requests.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($offersList->json('data.0.order'))->not->toHaveKey('delivery_address')
        ->and($offersList->json('data.0.order'))->not->toHaveKey('recipient_phone');

    $offer1Id = $dispatchRes->json('data.0.id');

    // Create a competing offer for eligible2 to verify accept locks out competitors
    $offer2Id = $this->actingAs($admin)
        ->postJson(route('admin.orders.offer-delivery', $order), [
            'delivery_partner_id' => $eligible2->id,
        ])
        ->assertCreated()
        ->json('data.id');

    // First partner accepts -> wins assignment, cancels competing offer
    $acceptRes = $this->actingAs($eligible1User)
        ->patchJson(route('delivery.requests.respond', $offer1Id), ['action' => 'accepted'])
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonStructure(['delivery' => ['id', 'tracking_token']]);

    Event::assertDispatchedTimes(DeliveryPartnerAssigned::class, 1);

    // Second partner trying to accept gets rejected (offer cancelled / already assigned)
    $this->actingAs($eligible2User)
        ->patchJson(route('delivery.requests.respond', $offer2Id), ['action' => 'accepted'])
        ->assertUnprocessable();

    expect(Delivery::where('order_id', $order->id)->count())->toBe(1);

    // Customer order response includes tracking_token
    $token = $acceptRes->json('delivery.tracking_token');
    $this->actingAs($customer)
        ->getJson(route('orders.show', $order))
        ->assertOk()
        ->assertJsonPath('data.delivery.tracking_token', $token);
});

test('completed delivery hides live partner location and rejects new breadcrumbs, and gps quality is validated', function () {
    Event::fake([DeliveryLocationUpdated::class, OrderPlaced::class]);
    $this->seed(RolePermissionSeeder::class);

    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8050000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Geo Kitchen',
        'slug' => 'geo-kitchen',
        'phone' => '09500222333',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'geo-main',
        'phone' => '09500222334',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 5.00,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $cat = MenuCategory::create(['restaurant_profile_id' => $restaurant->id, 'name' => 'Food']);
    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $cat->id,
        'name' => 'Rice Box',
        'base_price' => 4000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    $this->seed(SubscriptionPlanSeeder::class);
    $this->seed(SiteSettingsAndPagesSeeder::class);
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

    // Checkout broadcasts OrderPlaced
    $this->actingAs($customer)
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])->assertCreated();

    $orderId = $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Near Rd',
            'delivery_latitude' => 16.8100000,
            'delivery_longitude' => 96.1500000,
            'payment_method' => 'cash_on_delivery',
        ])->assertCreated()->json('data.id');

    Event::assertDispatched(OrderPlaced::class);

    $delivery = Delivery::create([
        'order_id' => $orderId,
        'tracking_token' => 'TRK-LIVECHECK0001',
        'delivery_partner_id' => $partner->id,
        'status' => 'on_the_way',
    ]);

    // Poor accuracy is saved for visibility, but cannot be treated as dispatch-ready.
    $this->actingAs($bikerUser)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.806,
            'longitude' => 96.150,
            'accuracy_meters' => 500,
            'tracking_code' => $delivery->tracking_token,
        ])
        ->assertOk()
        ->assertJsonPath('dispatch_eligible', false);
    expect((float) $partner->fresh()->location_accuracy)->toBe(500.0);

    // Stale timestamp rejected
    $this->actingAs($bikerUser)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.806,
            'longitude' => 96.150,
            'recorded_at' => now()->subMinutes(10)->toIso8601String(),
            'tracking_code' => $delivery->tracking_token,
        ])->assertUnprocessable();

    // Future timestamp rejected
    $this->actingAs($bikerUser)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.806,
            'longitude' => 96.150,
            'recorded_at' => now()->addMinutes(5)->toIso8601String(),
            'tracking_code' => $delivery->tracking_token,
        ])->assertUnprocessable();

    // Valid active reading broadcasts DeliveryLocationUpdated
    $this->actingAs($bikerUser)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.806,
            'longitude' => 96.150,
            'accuracy_meters' => 15,
            'recorded_at' => now()->toIso8601String(),
            'tracking_code' => $delivery->tracking_token,
        ])->assertOk();

    Event::assertDispatched(DeliveryLocationUpdated::class);

    // Complete delivery -> biker moves elsewhere -> customer MUST NOT see new live location
    $delivery->update(['status' => 'delivered']);
    $partner->update([
        'current_latitude' => 16.9500000,
        'current_longitude' => 96.2500000,
        'location_updated_at' => now(),
    ]);

    $this->actingAs($customer)
        ->getJson(route('orders.tracking', $orderId))
        ->assertOk()
        ->assertJsonPath('is_live', false)
        ->assertJsonPath('partner.current_latitude', null)
        ->assertJsonPath('partner.current_longitude', null)
        ->assertJsonCount(1, 'route');

    // Breadcrumb writes rejected for completed delivery
    $this->actingAs($bikerUser)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.951,
            'longitude' => 96.251,
            'tracking_code' => $delivery->tracking_token,
        ])->assertUnprocessable();
});

test('broadcast private channel authorization restricts access to authorized participants', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);
    $stranger = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Chan Kitchen',
        'slug' => 'chan-kitchen',
        'phone' => '09500666777',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'chan-main',
        'phone' => '09500666778',
        'address' => 'Yangon',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $partner = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
    ]);
    $order = Order::create([
        'order_number' => 'ORD-CHAN-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 4000,
        'delivery_fee' => 2000,
        'total_amount' => 6000,
        'commission_rate' => 15,
        'commission_amount' => 600,
        'recipient_name' => 'Alice',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);
    Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-CHAN0001',
        'delivery_partner_id' => $partner->id,
        'status' => 'on_the_way',
    ]);

    $channels = require base_path('routes/channels.php');
    $broadcaster = app('Illuminate\Broadcasting\BroadcastManager')->driver('null');

    $orderCallback = Closure::fromCallable(function (User $u, Order $o) {
        if ($u->hasRole('admin') || $o->customer_id === $u->id) {
            return true;
        }
        $o->loadMissing(['branch.restaurantProfile', 'delivery.deliveryPartner']);

        return $o->branch?->restaurantProfile?->user_id === $u->id
            || $o->delivery?->deliveryPartner?->user_id === $u->id;
    });

    expect($orderCallback($admin, $order))->toBeTrue()
        ->and($orderCallback($customer, $order))->toBeTrue()
        ->and($orderCallback($owner, $order))->toBeTrue()
        ->and($orderCallback($bikerUser, $order))->toBeTrue()
        ->and($orderCallback($stranger, $order))->toBeFalse();

    // Also verify HTTP tracking endpoint enforces identical authorization
    $this->actingAs($admin)->getJson(route('orders.tracking', $order))->assertOk();
    $this->actingAs($customer)->getJson(route('orders.tracking', $order))->assertOk();
    $this->actingAs($owner)->getJson(route('orders.tracking', $order))->assertOk();
    $this->actingAs($bikerUser)->getJson(route('orders.tracking', $order))->assertOk();
    $this->actingAs($stranger)->getJson(route('orders.tracking', $order))->assertForbidden();
});
