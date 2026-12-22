<?php

use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\DeliveryPartnerProfile;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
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

function approveMenuForOrderTest(RestaurantProfile $restaurant, MenuItem $item): void
{
    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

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
        'user_id' => $restaurant->user_id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();
}

test('complete food ordering lifecycle works end to end across all four roles', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959999000111',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Apex Kitchen',
        'slug' => 'apex-kitchen',
        'phone' => '09500111222',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'apex-kitchen-main',
        'phone' => '09500111223',
        'address' => 'Downtown Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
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
        'name' => 'Grilled Chicken Bowl',
        'base_price' => 5000.00,
        'is_available' => true,
    ]);
    approveMenuForOrderTest($restaurant, $item);

    $address = CustomerAddress::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'recipient_name' => 'Alice',
        'contact_phone' => '09999000111',
        'address_line' => '123 Test Street',
        'city' => 'Yangon',
        'latitude' => 16.8100000,
        'longitude' => 96.1500000,
        'is_default' => true,
    ]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    // 1. Customer adds 2 items to cart (subtotal = 10,000)
    $this->actingAs($customer)
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
        ])
        ->assertCreated();

    // 2. Customer checks out with COD (~1.1km away -> 2,000 delivery fee -> total 12,000)
    $orderRes = $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'customer_address_id' => $address->id,
            'payment_method' => 'cash_on_delivery',
            'customer_note' => 'No spicy',
        ])
        ->assertCreated()
        ->assertJsonPath('data.order_status', 'pending')
        ->assertJsonPath('data.payment_status', 'unpaid');

    $orderId = $orderRes->json('data.id');
    expect((float) $orderRes->json('data.subtotal'))->toBe(10000.0)
        ->and((float) $orderRes->json('data.delivery_fee'))->toBe(2000.0)
        ->and((float) $orderRes->json('data.total_amount'))->toBe(12000.0)
        ->and((float) $orderRes->json('data.commission_amount'))->toBe(1500.0)
        ->and(Cart::where('user_id', $customer->id)->exists())->toBeFalse();

    // 3. Restaurant accepts -> prepares -> ready_for_pickup
    $this->actingAs($owner)
        ->patchJson(route('restaurant.orders.status', $orderId), ['status' => 'accepted'])
        ->assertOk()
        ->assertJsonPath('data.order_status', 'accepted');

    $this->actingAs($owner)
        ->patchJson(route('restaurant.orders.status', $orderId), ['status' => 'preparing'])
        ->assertOk();

    $this->actingAs($owner)
        ->patchJson(route('restaurant.orders.status', $orderId), ['status' => 'ready_for_pickup'])
        ->assertOk();

    // 4. Admin assigns approved delivery partner
    $deliveryRes = $this->actingAs($admin)
        ->postJson(route('admin.orders.assign-delivery', $orderId), [
            'delivery_partner_id' => $partner->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'assigned');

    $deliveryId = $deliveryRes->json('data.id');
    expect((float) $deliveryRes->json('data.cash_collected'))->toBe(12000.0);

    // 5. Biker fulfills delivery -> COD automatically marked paid & order completed
    $this->actingAs($bikerUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'accepted'])
        ->assertOk();

    $this->actingAs($bikerUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'picked_up'])
        ->assertOk();

    $this->actingAs($bikerUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'on_the_way'])
        ->assertOk();

    $this->actingAs($bikerUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'delivered', 'cash_collected' => 12000])
        ->assertOk()
        ->assertJsonPath('data.status', 'delivered')
        ->assertJsonPath('data.order.order_status', 'completed')
        ->assertJsonPath('data.order.payment_status', 'paid');

    // 6. Invalid delivery transition after delivered is rejected
    $this->actingAs($bikerUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'accepted'])
        ->assertUnprocessable();

    // 7. Customer can inspect full history
    $this->actingAs($customer)
        ->getJson(route('orders.show', $orderId))
        ->assertOk()
        ->assertJsonPath('data.order_status', 'completed')
        ->assertJsonCount(8, 'data.status_histories')
        ->assertJsonPath('data.payments.0.status', 'paid');

    // Wrong role blocked from restaurant status endpoint
    $this->actingAs($customer)
        ->patchJson(route('restaurant.orders.status', $orderId), ['status' => 'accepted'])
        ->assertForbidden();
});

test('checkout rejects unavailable items, unpaired coords, and out-of-radius addresses', function () {
    $this->seed(RolePermissionSeeder::class);

    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Radius Kitchen',
        'slug' => 'radius-kitchen',
        'phone' => '09500999888',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'radius-kitchen-main',
        'phone' => '09500999889',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 3.00,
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
        'name' => 'Noodle Bowl',
        'base_price' => 4000,
        'is_available' => true,
    ]);
    approveMenuForOrderTest($restaurant, $item);

    $this->actingAs($customer)
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    // Unpaired latitude without longitude -> 422
    $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Test Rd',
            'delivery_latitude' => 16.81,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['delivery_longitude']);

    // Out-of-radius address (~11 km > 3 km) -> 422
    $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Far Away',
            'delivery_latitude' => 16.90,
            'delivery_longitude' => 96.15,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertUnprocessable();

    // Item becomes unavailable after being added to cart -> 422
    $item->update(['is_available' => false]);

    $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Alice',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Nearby',
            'delivery_latitude' => 16.805,
            'delivery_longitude' => 96.15,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertUnprocessable();
});

test('non-cod order completes automatically once delivered and paid', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222444',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Pay Kitchen',
        'slug' => 'pay-kitchen',
        'phone' => '09500888777',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'pay-kitchen-main',
        'phone' => '09500888778',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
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
        'name' => 'Curry Set',
        'base_price' => 6000,
        'is_available' => true,
    ]);
    approveMenuForOrderTest($restaurant, $item);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $this->actingAs($customer)
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    $orderRes = $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'recipient_name' => 'Bob',
            'recipient_phone' => '09111222444',
            'delivery_address' => 'Nearby',
            'delivery_latitude' => 16.805,
            'delivery_longitude' => 96.15,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-E2E-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertCreated();

    $orderId = $orderRes->json('data.id');
    $paymentId = $orderRes->json('data.payments.0.id');

    $this->actingAs($owner)->patchJson(route('restaurant.orders.status', $orderId), ['status' => 'accepted'])->assertOk();
    $this->actingAs($owner)->patchJson(route('restaurant.orders.status', $orderId), ['status' => 'preparing'])->assertOk();
    $this->actingAs($owner)->patchJson(route('restaurant.orders.status', $orderId), ['status' => 'ready_for_pickup'])->assertOk();

    // Unpaid online order cannot be assigned to a rider before admin approves payment
    $this->actingAs($admin)
        ->postJson(route('admin.orders.assign-delivery', $orderId), ['delivery_partner_id' => $partner->id])
        ->assertStatus(422);

    // Admin verifies KBZPay payment -> enables rider assignment
    $this->actingAs($admin)
        ->patchJson(route('admin.payments.status', $paymentId), [
            'status' => 'paid',
            'transaction_reference' => 'KBZ-123456',
        ])
        ->assertOk()
        ->assertJsonPath('data.order.payment_status', 'paid');

    $deliveryId = $this->actingAs($admin)
        ->postJson(route('admin.orders.assign-delivery', $orderId), ['delivery_partner_id' => $partner->id])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($bikerUser)->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'accepted'])->assertOk();
    $this->actingAs($bikerUser)->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'picked_up'])->assertOk();
    $this->actingAs($bikerUser)->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'on_the_way'])->assertOk();

    // Paid online order auto-completes once delivered
    $this->actingAs($bikerUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'delivered'])
        ->assertOk()
        ->assertJsonPath('data.order.order_status', 'completed');
});
