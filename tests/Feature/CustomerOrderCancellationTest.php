<?php

use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PublicPage;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

function setupCancellationFixture(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);
    $otherCustomer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222444',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $riderUser = User::factory()->create([
        'role_id' => Role::where('slug', 'delivery_partner')->value('id'),
        'phone' => '+959700999888',
    ]);

    $rider = DeliveryPartnerProfile::create([
        'user_id' => $riderUser->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-CANC-01',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8010000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now()->subSeconds(10),
        'verified_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Cancel Guard Kitchen',
        'slug' => 'cancel-guard-kitchen-'.uniqid(),
        'phone' => '09500333111',
        'approval_status' => 'approved',
        'commission_rate' => 15,
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Cancel Guard Branch',
        'slug' => 'cancel-guard-branch-'.uniqid(),
        'phone' => '09500333112',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 10.00,
        'minimum_order_amount' => 1000.00,
        'approval_status' => 'approved',
        'operating_status' => 'online',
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

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Bowls',
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Curry Bowl',
        'base_price' => 6000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    return compact('customer', 'otherCustomer', 'owner', 'riderUser', 'rider', 'restaurant', 'branch', 'item');
}

function createPendingOrderForCancelTest(array $ctx, string $paymentMethod = 'cash_on_delivery'): Order
{
    test()->actingAs($ctx['customer'])
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $ctx['item']->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    $payload = [
        'recipient_name' => 'Cancel Tester',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon Test St',
        'delivery_latitude' => 16.8100000,
        'delivery_longitude' => 96.1500000,
        'payment_method' => $paymentMethod,
    ];

    if (! in_array($paymentMethod, ['cash_on_delivery', 'mmqr'], true)) {
        Storage::fake('local');
        $payload['payment_transaction_id'] = 'TXN-CANCEL-TEST-001';
        $payload['payment_receipt'] = UploadedFile::fake()->image('receipt.jpg');
    }

    $orderId = test()->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), $payload)
        ->assertCreated()
        ->json('data.id');

    return Order::findOrFail($orderId);
}

test('customer can cancel an owned pending order, cancelling pending rider offers and notifying restaurant owner', function () {
    Queue::fake();
    $ctx = setupCancellationFixture();
    $order = createPendingOrderForCancelTest($ctx);

    $offer = DeliveryRequest::where('order_id', $order->id)->firstOrFail();
    expect($offer->status)->toBe('pending');

    Notification::fake();

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $order), ['reason' => 'Ordered wrong dish'])
        ->assertOk()
        ->assertJsonPath('data.order_status', 'cancelled')
        ->assertJsonPath('data.cancellation_reason', 'Ordered wrong dish');

    expect($offer->refresh()->status)->toBe('cancelled')
        ->and($order->refresh()->order_status)->toBe('cancelled');

    Notification::assertSentToTimes($ctx['owner'], OrderStatusNotification::class, 1);

    // Repeated cancel attempt returns 422 and sends NO duplicate notifications
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $order), ['reason' => 'Second attempt'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Orders can only be cancelled before the restaurant accepts them.');

    Notification::assertSentToTimes($ctx['owner'], OrderStatusNotification::class, 1);
});

test('customer cancellation of a pending order with an assigned rider cancels delivery, notifies rider & owner, blocks pickup, and handles paid refunds idempotently', function () {
    Queue::fake();
    $ctx = setupCancellationFixture();
    $order = createPendingOrderForCancelTest($ctx, 'kbzpay');

    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    $payment->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
    $order->forceFill(['payment_status' => 'paid'])->save();
    app(\App\Services\DeliveryDispatchService::class)->dispatchNextForOrder($order->refresh());

    app(\App\Services\DeliveryDispatchService::class)->dispatchNextForOrder($order->refresh());

    $offer = DeliveryRequest::where('order_id', $order->id)->firstOrFail();
    $deliveryId = $this->actingAs($ctx['riderUser'])
        ->patchJson(route('delivery.requests.respond', $offer->id), ['action' => 'accepted'])
        ->assertOk()
        ->json('delivery.id');

    expect($order->refresh()->order_status)->toBe('pending');

    Notification::fake();

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $order), ['reason' => 'Changed plans before restaurant accepted'])
        ->assertOk()
        ->assertJsonPath('data.order_status', 'cancelled');

    $delivery = Delivery::findOrFail($deliveryId);
    expect($delivery->status)->toBe('cancelled')
        ->and($delivery->failure_reason)->toBe('Changed plans before restaurant accepted')
        ->and(Refund::where('payment_id', $payment->id)->count())->toBe(1)
        ->and(Refund::where('payment_id', $payment->id)->first()->status)->toBe(Refund::STATUS_PENDING);

    Notification::assertSentToTimes($ctx['riderUser'], OrderStatusNotification::class, 1);
    Notification::assertSentToTimes($ctx['owner'], OrderStatusNotification::class, 1);

    // Rider cannot pick up cancelled order
    $this->actingAs($ctx['riderUser'])
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'picked_up'])
        ->assertUnprocessable();

    // Repeated cancel attempt does NOT create duplicate refunds or notifications
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $order), ['reason' => 'Retry'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Orders can only be cancelled before the restaurant accepts them.');

    expect(Refund::where('payment_id', $payment->id)->count())->toBe(1);
    Notification::assertSentToTimes($ctx['riderUser'], OrderStatusNotification::class, 1);
    Notification::assertSentToTimes($ctx['owner'], OrderStatusNotification::class, 1);
});

test('customer cannot cancel orders after restaurant accepts (accepted, preparing, ready_for_pickup, picked_up, on_the_way)', function (string $status) {
    Queue::fake();
    $ctx = setupCancellationFixture();
    $order = createPendingOrderForCancelTest($ctx);

    $order->forceFill(['order_status' => $status])->save();

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.cancel', $order), ['reason' => 'Too late'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Orders can only be cancelled before the restaurant accepts them.');

    expect($order->refresh()->order_status)->toBe($status);
})->with(['accepted', 'preparing', 'ready_for_pickup', 'picked_up', 'on_the_way']);

test('customer cannot cancel another customer order (403)', function () {
    Queue::fake();
    $ctx = setupCancellationFixture();
    $order = createPendingOrderForCancelTest($ctx);

    $this->actingAs($ctx['otherCustomer'])
        ->postJson(route('orders.cancel', $order), ['reason' => 'Unauthorized'])
        ->assertForbidden();

    expect($order->refresh()->order_status)->toBe('pending');
});

test('restaurant partner retains ability to cancel accepted and preparing orders', function () {
    Queue::fake();
    $ctx = setupCancellationFixture();

    // Cancel accepted order by restaurant
    $acceptedOrder = createPendingOrderForCancelTest($ctx);
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $acceptedOrder), ['status' => 'accepted'])
        ->assertOk();
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $acceptedOrder), ['status' => 'cancelled', 'remarks' => 'Kitchen emergency'])
        ->assertOk()
        ->assertJsonPath('data.order_status', 'cancelled');

    // Cancel preparing order by restaurant
    $preparingOrder = createPendingOrderForCancelTest($ctx);
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $preparingOrder), ['status' => 'accepted'])
        ->assertOk();
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $preparingOrder), ['status' => 'preparing'])
        ->assertOk();
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $preparingOrder), ['status' => 'cancelled', 'remarks' => 'Out of stock'])
        ->assertOk()
        ->assertJsonPath('data.order_status', 'cancelled');
});
