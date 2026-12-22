<?php

use App\Models\AuditLog;
use App\Models\CuisineCategory;
use App\Models\DeliveryPartnerProfile;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;

test('wave 1: addresses, branch hours/status/overrides, subscriptions, biker availability, search, and notifications work', function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(SubscriptionPlanSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111111111',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $biker = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    // Customer address CRUD & default switching
    $addr1 = $this->actingAs($customer)
        ->postJson(route('addresses.store'), [
            'label' => 'Home',
            'recipient_name' => 'Alice',
            'contact_phone' => '09111111111',
            'address_line' => '123 St',
            'city' => 'Yangon',
            'latitude' => 16.80,
            'longitude' => 96.15,
        ])
        ->assertCreated()
        ->assertJsonPath('data.is_default', true)
        ->json('data.id');

    $addr2 = $this->actingAs($customer)
        ->postJson(route('addresses.store'), [
            'label' => 'Office',
            'recipient_name' => 'Alice',
            'contact_phone' => '09111111111',
            'address_line' => '456 St',
            'city' => 'Yangon',
            'is_default' => true,
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($customer)
        ->patchJson(route('addresses.default', $addr1))
        ->assertOk()
        ->assertJsonPath('data.is_default', true);

    expect($addr2)->not->toBe($addr1);

    // Restaurant profile, subscription purchase & admin activation
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Lotus Noodles',
        'slug' => 'lotus-noodles',
        'phone' => '09500111222',
        'approval_status' => 'approved',
    ]);

    $cuisine = CuisineCategory::create(['name' => 'Myanmar', 'slug' => 'myanmar']);
    $restaurant->cuisineCategories()->attach($cuisine->id);

    // Public search & cuisine filter: ineligible before active subscription & online branch
    $this->getJson(route('restaurants.index', ['q' => 'Lotus', 'cuisine' => 'myanmar']))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    $subId = $this->actingAs($owner)
        ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $plan->id])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->json('data.id');

    $this->actingAs($admin)
        ->patchJson(route('admin.subscriptions.status', $subId), [
            'status' => 'active',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'KBZ-FULL-001',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    expect($restaurant->refresh()->canCreateBranch())->toBeTrue();

    // Branch hours, operating status, and menu item override
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'lotus-main',
        'phone' => '09500111223',
        'address' => 'Yangon',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'offline',
    ]);

    $this->actingAs($owner)
        ->patchJson(route('restaurant.branches.status', $branch), ['operating_status' => 'online'])
        ->assertOk()
        ->assertJsonPath('data.operating_status', 'online');

    // Now eligible in public search & cuisine filter
    $this->getJson(route('restaurants.index', ['q' => 'Lotus', 'cuisine' => 'myanmar']))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($owner)
        ->putJson(route('restaurant.branches.hours', $branch), [
            'hours' => [
                ['day_of_week' => 1, 'opening_time' => '09:00', 'closing_time' => '21:00'],
                ['day_of_week' => 0, 'is_closed' => true],
            ],
        ])
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $cat = MenuCategory::create(['restaurant_profile_id' => $restaurant->id, 'name' => 'Noodles']);
    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $cat->id,
        'name' => 'Mohinga',
        'base_price' => 3000,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    $this->seed(SiteSettingsAndPagesSeeder::class);
    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $this->actingAs($owner)
        ->putJson(route('restaurant.branches.menu-items.override', [$branch, $item]), [
            'is_available' => true,
            'price_override' => 3500,
        ])
        ->assertOk()
        ->assertJsonPath('data.price_override', '3500.00');

    // Biker availability toggle (blocked when pending, allowed when approved)
    $partner = DeliveryPartnerProfile::create([
        'user_id' => $biker->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'pending',
    ]);

    $this->actingAs($biker)
        ->patchJson(route('delivery.availability.update'), ['availability_status' => 'available'])
        ->assertUnprocessable();

    $partner->update(['verification_status' => 'approved']);
    $biker->unsetRelation('deliveryPartnerProfile');

    $this->actingAs($biker)
        ->patchJson(route('delivery.availability.update'), ['availability_status' => 'available'])
        ->assertOk()
        ->assertJsonPath('data.availability_status', 'available');

    // Notification created on order checkout & readable
    $this->actingAs($customer)
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'customer_address_id' => $addr1,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertCreated();

    $this->actingAs($owner)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonPath('meta.unread_count', 1);

    $this->actingAs($owner)
        ->postJson(route('notifications.read-all'))
        ->assertOk();

    expect($owner->unreadNotifications()->count())->toBe(0);
});

test('wave 2: addons, vouchers, refunds, reviews, favourites, rbac sync, earnings, and audit logs work', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111111111',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Spice Corner',
        'slug' => 'spice-corner',
        'phone' => '09500333444',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'spice-main',
        'phone' => '09500333445',
        'address' => 'Yangon',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $cat = MenuCategory::create(['restaurant_profile_id' => $restaurant->id, 'name' => 'Curry']);
    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $cat->id,
        'name' => 'Chicken Curry',
        'base_price' => 5000,
    ]);

    // Add-on group & attach
    $groupId = $this->actingAs($owner)
        ->postJson(route('restaurant.addon-groups.store'), [
            'name' => 'Spice Level',
            'addons' => [['name' => 'Extra Spicy', 'price' => 0]],
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($owner)
        ->postJson(route('restaurant.menu-items.addon-groups.attach', [$item, $groupId]))
        ->assertOk();

    // Favourites toggle
    $this->actingAs($customer)
        ->postJson(route('favourites.toggle', $restaurant))
        ->assertCreated()
        ->assertJsonPath('favourited', true);

    // Completed order -> Review
    $order = Order::create([
        'order_number' => 'ORD-REV-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 5000,
        'delivery_fee' => 2000,
        'total_amount' => 7000,
        'commission_rate' => 15,
        'commission_amount' => 750,
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'recipient_name' => 'Alice',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);

    $this->actingAs($customer)
        ->postJson(route('orders.review.store', $order), [
            'restaurant_rating' => 5,
            'comment' => 'Delicious!',
        ])
        ->assertCreated();

    $this->getJson(route('restaurants.reviews.index', $restaurant))
        ->assertOk()
        ->assertJsonPath('meta.average_restaurant_rating', 5);

    // Earnings
    $this->actingAs($owner)
        ->getJson(route('restaurant.earnings'))
        ->assertOk()
        ->assertJsonPath('data.net_earnings', 4250);

    // Admin voucher
    $this->actingAs($admin)
        ->postJson(route('admin.vouchers.store'), [
            'code' => 'WELCOME10',
            'name' => 'Welcome 10%',
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ])
        ->assertCreated();

    // Admin refund + audit log
    $payment = Payment::create([
        'order_id' => $order->id,
        'payment_method' => 'kbzpay',
        'amount' => 7000,
        'status' => 'paid',
    ]);

    $refundId = $this->actingAs($admin)
        ->postJson(route('admin.refunds.store', $payment), [
            'amount' => 2000,
            'reason' => 'Late delivery',
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($admin)
        ->patchJson(route('admin.refunds.process', $refundId), ['status' => 'processed'])
        ->assertOk();

    expect($payment->refresh()->status)->toBe('partially_refunded');

    // Admin role permissions sync
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $permIds = Permission::whereIn('slug', ['orders.create', 'orders.view'])->pluck('id')->all();

    $this->actingAs($admin)
        ->putJson(route('admin.roles.permissions.sync', $customerRole), ['permission_ids' => $permIds])
        ->assertOk();

    $this->actingAs($admin)
        ->getJson(route('admin.audit-logs.index'))
        ->assertOk();

    expect(AuditLog::where('action', 'voucher.created')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'refund.created')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'refund.processed')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'role.permissions.synced')->exists())->toBeTrue();
});

test('wave 3: service zones, delivery requests, settlements, support tickets, and system settings work', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111111111',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    // Service zone & fee rule
    $zoneId = $this->actingAs($admin)
        ->postJson(route('admin.service-zones.store'), [
            'name' => 'Yangon Central',
            'boundary' => [[16.75, 96.10], [16.88, 96.10], [16.88, 96.22], [16.75, 96.22]],
            'base_delivery_fee' => 1500,
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($admin)
        ->postJson(route('admin.service-zones.fee-rules.store', $zoneId), [
            'minimum_distance_km' => 0,
            'maximum_distance_km' => 3,
            'fee' => 2000,
        ])
        ->assertCreated();

    // Delivery request offer & biker accept creates Delivery with tracking_token
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Wave3 Kitchen',
        'slug' => 'wave3-kitchen',
        'phone' => '09500777888',
        'approval_status' => 'approved',
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'wave3-main',
        'phone' => '09500777889',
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
        'availability_status' => 'available',
    ]);
    $order = Order::create([
        'order_number' => 'ORD-W3-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 8000,
        'delivery_fee' => 2000,
        'total_amount' => 10000,
        'commission_rate' => 15,
        'commission_amount' => 1200,
        'order_status' => 'accepted',
        'recipient_name' => 'Alice',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);

    $reqId = $this->actingAs($admin)
        ->postJson(route('admin.orders.offer-delivery', $order), [
            'delivery_partner_id' => $partner->id,
            'expires_in_seconds' => 120,
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($bikerUser)
        ->patchJson(route('delivery.requests.respond', $reqId), ['action' => 'accepted'])
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonStructure(['delivery' => ['id', 'tracking_token']]);

    // Settlement
    $settlementId = $this->actingAs($admin)
        ->postJson(route('admin.settlements.store'), [
            'restaurant_profile_id' => $restaurant->id,
            'settlement_type' => 'restaurant_payout',
            'amount' => 6800,
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($admin)
        ->patchJson(route('admin.settlements.process', $settlementId), ['status' => 'processed'])
        ->assertOk()
        ->assertJsonPath('data.status', 'processed');

    // Support ticket & reply
    $ticketId = $this->actingAs($customer)
        ->postJson(route('support-tickets.store'), [
            'order_id' => $order->id,
            'subject' => 'Order inquiry',
            'description' => 'When will my food arrive?',
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($admin)
        ->postJson(route('support-tickets.reply', $ticketId), ['message' => 'On the way shortly!'])
        ->assertCreated();

    $this->actingAs($admin)
        ->patchJson(route('support-tickets.status', $ticketId), ['status' => 'resolved'])
        ->assertOk();

    // System settings
    $this->actingAs($admin)
        ->putJson(route('admin.settings.upsert'), [
            'key' => 'currency',
            'value' => 'MMK',
            'group' => 'general',
            'type' => 'string',
        ])
        ->assertOk()
        ->assertJsonPath('data.value', 'MMK');
});
