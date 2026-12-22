<?php

use App\Events\DeliveryOfferUpdated;
use App\Models\Addon;
use App\Models\AddonGroup;
use App\Models\CuisineCategory;
use App\Models\CustomerAddress;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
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
use App\Services\OrderStatusService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Illuminate\Support\Facades\Event;

function seedAuditContext(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959777000111',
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
        'current_longitude' => 96.1550000,
        'location_updated_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Audit Kitchen',
        'slug' => 'audit-kitchen',
        'phone' => '09500123456',
        'approval_status' => 'approved',
        'policy_accepted_version' => '1.0',
        'policy_accepted_at' => now(),
    ]);

    $plan = SubscriptionPlan::create([
        'name' => 'Audit Plan',
        'slug' => 'audit-plan',
        'price' => 0,
        'billing_cycle' => 'monthly',
        'duration_days' => 30,
        'max_branches' => 5,
        'max_menu_items' => 50,
        'commission_rate' => 10,
        'is_active' => true,
    ]);

    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDays(29),
        'max_branches_snapshot' => 5,
        'max_menu_items_snapshot' => 50,
        'commission_rate_snapshot' => 10,
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'audit-main',
        'phone' => '09500123457',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 10,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $cuisine = CuisineCategory::create([
        'name' => 'Burmese',
        'slug' => 'burmese',
        'is_active' => true,
    ]);
    $restaurant->cuisineCategories()->sync([$cuisine->id]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Mains',
        'sort_order' => 1,
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Mohinga',
        'base_price' => 5000,
        'is_available' => true,
    ]);
    $item->forceFill([
        'moderation_status' => MenuItem::MODERATION_APPROVED,
        'reviewed_at' => now(),
    ])->save();

    $addonGroup = AddonGroup::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Extras',
        'min_selections' => 0,
        'max_selections' => 2,
    ]);
    $item->addonGroups()->sync([$addonGroup->id]);

    $eggAddon = Addon::create([
        'addon_group_id' => $addonGroup->id,
        'name' => 'Boiled Egg',
        'price' => 800,
        'is_available' => true,
    ]);
    $fritterAddon = Addon::create([
        'addon_group_id' => $addonGroup->id,
        'name' => 'Bean Fritter',
        'price' => 700,
        'is_available' => true,
    ]);
    $unavailableAddon = Addon::create([
        'addon_group_id' => $addonGroup->id,
        'name' => 'Fish Cake',
        'price' => 1000,
        'is_available' => false,
    ]);

    $address = CustomerAddress::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'recipient_name' => 'Customer',
        'contact_phone' => '+959777000111',
        'phone_verified_at' => now(),
        'address_line' => '123 Pyay Rd',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8100000,
        'longitude' => 96.1550000,
        'is_default' => true,
    ]);

    return compact('admin', 'customer', 'owner', 'bikerUser', 'partner', 'restaurant', 'branch', 'item', 'addonGroup', 'eggAddon', 'fritterAddon', 'unavailableAddon', 'address');
}

test('customer can only cancel pending orders and status transition cleans up offers and deliveries', function () {
    Event::fake([DeliveryOfferUpdated::class]);
    $ctx = seedAuditContext();

    $pendingOrder = Order::create([
        'order_number' => 'ORD-PEND-1',
        'customer_id' => $ctx['customer']->id,
        'restaurant_branch_id' => $ctx['branch']->id,
        'subtotal' => 5000,
        'delivery_fee' => 1500,
        'total_amount' => 6500,
        'commission_rate' => 10,
        'commission_amount' => 500,
        'order_status' => 'pending',
        'recipient_name' => 'Customer',
        'recipient_phone' => '+959777000111',
        'delivery_address' => '123 Pyay Rd',
    ]);

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $pendingOrder), ['reason' => 'Changed mind'])
        ->assertOk()
        ->assertJsonPath('data.order_status', 'cancelled');

    $acceptedOrder = Order::create([
        'order_number' => 'ORD-ACC-1',
        'customer_id' => $ctx['customer']->id,
        'restaurant_branch_id' => $ctx['branch']->id,
        'subtotal' => 5000,
        'delivery_fee' => 1500,
        'total_amount' => 6500,
        'commission_rate' => 10,
        'commission_amount' => 500,
        'order_status' => 'accepted',
        'recipient_name' => 'Customer',
        'recipient_phone' => '+959777000111',
        'delivery_address' => '123 Pyay Rd',
    ]);

    // Customer cannot cancel an accepted order
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $acceptedOrder))
        ->assertStatus(422);

    // Admin/system cancelling an accepted order cleans up pending offers & active delivery
    $pendingOffer = DeliveryRequest::create([
        'order_id' => $acceptedOrder->id,
        'delivery_partner_id' => $ctx['partner']->id,
        'status' => 'pending',
        'offered_at' => now(),
        'expires_at' => now()->addMinute(),
    ]);
    $delivery = Delivery::create([
        'order_id' => $acceptedOrder->id,
        'tracking_token' => 'TRK-AUDIT-1',
        'delivery_partner_id' => $ctx['partner']->id,
        'status' => 'accepted',
        'assigned_at' => now(),
    ]);

    app(OrderStatusService::class)->transition($acceptedOrder, 'cancelled', $ctx['admin'], 'Kitchen closed');

    expect($pendingOffer->refresh()->status)->toBe('cancelled')
        ->and($delivery->refresh()->status)->toBe('failed');
    Event::assertDispatched(DeliveryOfferUpdated::class);
});

test('delivery offer and respond enforce order status, partner availability, and duplicate offer guards', function () {
    $ctx = seedAuditContext();

    $pendingOrder = Order::create([
        'order_number' => 'ORD-GUARD-1',
        'customer_id' => $ctx['customer']->id,
        'restaurant_branch_id' => $ctx['branch']->id,
        'subtotal' => 5000,
        'delivery_fee' => 1500,
        'total_amount' => 6500,
        'commission_rate' => 10,
        'commission_amount' => 500,
        'order_status' => 'pending',
        'recipient_name' => 'Customer',
        'recipient_phone' => '+959777000111',
        'delivery_address' => '123 Pyay Rd',
    ]);

    // Cannot offer pending order
    $this->actingAs($ctx['admin'])
        ->postJson("/admin/orders/{$pendingOrder->id}/offer-delivery", [
            'delivery_partner_id' => $ctx['partner']->id,
        ])
        ->assertStatus(422);

    $pendingOrder->forceFill(['order_status' => 'accepted'])->save();

    // Cannot offer offline partner
    $ctx['partner']->forceFill(['availability_status' => 'offline'])->save();
    $this->actingAs($ctx['admin'])
        ->postJson("/admin/orders/{$pendingOrder->id}/offer-delivery", [
            'delivery_partner_id' => $ctx['partner']->id,
        ])
        ->assertStatus(422);

    $ctx['partner']->forceFill(['availability_status' => 'available'])->save();

    // First offer succeeds
    $offerRes = $this->actingAs($ctx['admin'])
        ->postJson("/admin/orders/{$pendingOrder->id}/offer-delivery", [
            'delivery_partner_id' => $ctx['partner']->id,
        ])
        ->assertCreated();

    // Duplicate pending offer is rejected
    $this->actingAs($ctx['admin'])
        ->postJson("/admin/orders/{$pendingOrder->id}/offer-delivery", [
            'delivery_partner_id' => $ctx['partner']->id,
        ])
        ->assertStatus(422);

    $offerId = $offerRes->json('data.id');

    // Partner cannot accept if order was cancelled after offer
    $pendingOrder->forceFill(['order_status' => 'cancelled'])->save();
    $this->actingAs($ctx['bikerUser'])
        ->patchJson(route('delivery.requests.respond', $offerId), ['action' => 'accepted'])
        ->assertStatus(422);
});

test('menu item addons are validated, priced in cart, and persisted on checkout', function () {
    $ctx = seedAuditContext();

    // Reject unavailable addon
    $this->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $ctx['item']->id,
            'quantity' => 1,
            'addon_ids' => [$ctx['unavailableAddon']->id],
        ])
        ->assertStatus(422);

    // Add item with two valid addons (5000 + 800 + 700 = 6500 per unit * 2 = 13000)
    $cartRes = $this->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $ctx['item']->id,
            'quantity' => 2,
            'addon_ids' => [$ctx['eggAddon']->id, $ctx['fritterAddon']->id],
        ]);
    expect($cartRes->status())->toBe(201, json_encode($cartRes->json()));
    $cartRes->assertJsonPath('summary.subtotal', 13000)
        ->assertJsonPath('items.0.addon_total', 3000);

    // Checkout persists addon_total and OrderItemAddon rows
    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertCreated();

    $orderId = $orderRes->json('data.id');
    $order = Order::with('items.addons')->findOrFail($orderId);

    expect((float) $order->subtotal)->toBe(13000.0)
        ->and((float) $order->items->first()->addon_total)->toBe(3000.0)
        ->and($order->items->first()->addons)->toHaveCount(2);
});

test('customer can place a second order at another restaurant while an order is active', function () {
    $ctx = seedAuditContext();

    // Place first order at Restaurant A
    $this->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $ctx['item']->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    $firstOrderId = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertCreated()
        ->json('data.id');

    // Create a second restaurant & branch
    $owner2 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $restaurant2 = RestaurantProfile::create([
        'user_id' => $owner2->id,
        'name' => 'Second Kitchen',
        'slug' => 'second-kitchen',
        'phone' => '09500999111',
        'approval_status' => 'approved',
        'policy_accepted_version' => '1.0',
        'policy_accepted_at' => now(),
    ]);
    $plan = SubscriptionPlan::firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant2->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDays(29),
        'max_branches_snapshot' => 5,
        'max_menu_items_snapshot' => 50,
        'commission_rate_snapshot' => 10,
    ]);
    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant2->id,
        'user_id' => $owner2->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);
    $branch2 = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant2->id,
        'name' => 'Second Branch',
        'slug' => 'second-main',
        'phone' => '09500999112',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 10,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $cat2 = MenuCategory::create([
        'restaurant_profile_id' => $restaurant2->id,
        'name' => 'Mains',
        'sort_order' => 1,
    ]);
    $item2 = MenuItem::create([
        'restaurant_profile_id' => $restaurant2->id,
        'menu_category_id' => $cat2->id,
        'name' => 'Shan Noodles',
        'base_price' => 4500,
        'is_available' => true,
    ]);
    $item2->forceFill([
        'moderation_status' => MenuItem::MODERATION_APPROVED,
        'reviewed_at' => now(),
    ])->save();

    // Add item from Restaurant B and checkout -> allowed while Order #1 is active
    $this->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $branch2->id,
            'menu_item_id' => $item2->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    $secondOrderId = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertCreated()
        ->json('data.id');

    expect($secondOrderId)->not->toBe($firstOrderId)
        ->and(Order::where('customer_id', $ctx['customer']->id)->count())->toBe(2);
});
