<?php

use App\Events\DeliveryOfferCreated;
use App\Events\DeliveryPartnerAssigned;
use App\Jobs\CascadeDeliveryDispatchJob;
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
use App\Services\DeliveryDispatchService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

function setupAutoDispatchFixture(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Auto Dispatch Kitchen',
        'slug' => 'auto-dispatch-kitchen-'.uniqid(),
        'phone' => '09500111999',
        'approval_status' => 'approved',
        'commission_rate' => 15,
    ]);

    // Branch pickup at (16.8000, 96.1500)
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Pickup Hub Branch',
        'slug' => 'pickup-hub-'.uniqid(),
        'phone' => '09500111998',
        'address' => 'Pickup Avenue, Yangon',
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
        'name' => 'Mains',
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Noodle Bowl',
        'base_price' => 5000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    return compact('admin', 'customer', 'owner', 'restaurant', 'branch', 'item');
}

function createRider(array $overrides = []): array
{
    $bikerRoleId = Role::where('slug', 'delivery_partner')->value('id');
    $user = User::factory()->create([
        'role_id' => $bikerRoleId,
        'name' => $overrides['name'] ?? 'Rider '.uniqid(),
        'phone' => $overrides['phone'] ?? '+959700'.random_int(100000, 999999),
    ]);

    $profile = DeliveryPartnerProfile::create(array_merge([
        'user_id' => $user->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-'.random_int(1000, 9999),
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8010000,
        'current_longitude' => 96.1500000,
        'location_updated_at' => now()->subSeconds(20),
        'verified_at' => now(),
    ], collect($overrides)->except(['name', 'phone'])->all()));

    return [$user, $profile];
}

function placeCustomerOrder(User $customer, RestaurantBranch $branch, MenuItem $item, array $overrides = []): array
{
    test()->actingAs($customer)
        ->postJson(route('cart.items.store'), [
            'restaurant_branch_id' => $branch->id,
            'menu_item_id' => $item->id,
            'quantity' => 1,
        ])
        ->assertCreated();

    $response = test()->actingAs($customer)
        ->postJson(route('orders.store'), array_merge([
            'recipient_name' => 'Customer Tester',
            'recipient_phone' => '09111222333',
            'delivery_address' => 'Customer Dropoff St',
            // Drop-off is ~4.4 km north of branch (16.8400, 96.1500)
            'delivery_latitude' => 16.8400000,
            'delivery_longitude' => 96.1500000,
            'payment_method' => 'cash_on_delivery',
        ], $overrides))
        ->assertCreated();

    return [$response, Order::findOrFail($response->json('data.id'))];
}

test('Test A: customer order auto-dispatches nearest rider by pickup coordinates, rider accepts first, restaurant accepts/prepares, rider delivers, and customer reviews', function () {
    Queue::fake();
    $ctx = setupAutoDispatchFixture();

    // Nearest to RESTAURANT PICKUP (16.8000, 96.1500) — only ~0.2 km away
    [$nearRiderUser, $nearRider] = createRider([
        'name' => 'Nearest Pickup Rider',
        'phone' => '+959700111001',
        'current_latitude' => 16.8015000,
        'current_longitude' => 96.1500000,
    ]);

    // Closer to CUSTOMER DROP-OFF (16.8400, 96.1500), ~3.9 km from restaurant pickup
    [$dropoffRiderUser, $dropoffRider] = createRider([
        'name' => 'Near Dropoff Rider',
        'phone' => '+959700111002',
        'current_latitude' => 16.8350000,
        'current_longitude' => 96.1500000,
    ]);

    // Place order -> NO restaurant acceptance, NO admin dispatch
    [$orderRes, $order] = placeCustomerOrder($ctx['customer'], $ctx['branch'], $ctx['item']);

    expect($order->order_status)->toBe('pending')
        ->and($orderRes->json('dispatch.status'))->toBe('offered');

    // Exactly ONE initial offer sent to the nearest rider by pickup coordinates
    $offers = DeliveryRequest::where('order_id', $order->id)->get();
    expect($offers)->toHaveCount(1)
        ->and($offers->first()->delivery_partner_id)->toBe($nearRider->id)
        ->and($offers->first()->status)->toBe('pending');

    Queue::assertPushed(CascadeDeliveryDispatchJob::class, 1);

    // Rider accepts BEFORE Restaurant accepts
    $offerId = $offers->first()->id;
    $acceptRes = $this->actingAs($nearRiderUser)
        ->patchJson(route('delivery.requests.respond', $offerId), ['action' => 'accepted'])
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted');

    $deliveryId = $acceptRes->json('delivery.id');

    // Order status MUST stay 'pending' (rider acceptance does NOT accept restaurant order)
    expect($order->refresh()->order_status)->toBe('pending')
        ->and(Delivery::where('order_id', $order->id)->count())->toBe(1);

    // Rider CANNOT pick up before Restaurant marks Ready for Pickup
    $this->actingAs($nearRiderUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'picked_up'])
        ->assertUnprocessable();

    // Restaurant accepts -> preparing -> ready_for_pickup while keeping assigned rider
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $order), ['status' => 'accepted'])
        ->assertOk();
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $order), ['status' => 'preparing'])
        ->assertOk();
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $order), ['status' => 'ready_for_pickup'])
        ->assertOk();

    expect(Delivery::where('order_id', $order->id)->count())->toBe(1);

    // Rider progresses full delivery lifecycle -> COD auto-completes order
    $this->actingAs($nearRiderUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'picked_up'])
        ->assertOk();
    $this->actingAs($nearRiderUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'on_the_way'])
        ->assertOk();
    $this->actingAs($nearRiderUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), [
            'status' => 'delivered',
            'cash_collected' => (float) $order->total_amount,
        ])
        ->assertOk();

    expect($order->refresh()->order_status)->toBe('completed')
        ->and($order->payment_status)->toBe('paid');

    // Customer submits restaurant + delivery review
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.review.store', $order), [
            'restaurant_rating' => 5,
            'delivery_rating' => 5,
            'comment' => 'Fast automatic rider dispatch and warm noodles!',
        ])
        ->assertCreated();
});

test('Test B: rider rejection automatically cascades to next nearest eligible rider', function () {
    Queue::fake();
    $ctx = setupAutoDispatchFixture();

    [$rider1User, $rider1] = createRider([
        'current_latitude' => 16.8010000,
        'current_longitude' => 96.1500000,
    ]);
    [$rider2User, $rider2] = createRider([
        'current_latitude' => 16.8040000,
        'current_longitude' => 96.1500000,
    ]);

    [, $order] = placeCustomerOrder($ctx['customer'], $ctx['branch'], $ctx['item']);

    $firstOffer = DeliveryRequest::where('order_id', $order->id)->firstOrFail();
    expect($firstOffer->delivery_partner_id)->toBe($rider1->id);

    // First rider rejects -> second rider automatically receives offer
    $this->actingAs($rider1User)
        ->patchJson(route('delivery.requests.respond', $firstOffer->id), ['action' => 'rejected'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    $offers = DeliveryRequest::where('order_id', $order->id)->orderBy('id')->get();
    expect($offers)->toHaveCount(2)
        ->and($offers[0]->status)->toBe('rejected')
        ->and($offers[1]->delivery_partner_id)->toBe($rider2->id)
        ->and($offers[1]->status)->toBe('pending');

    // Second rider accepts successfully
    $this->actingAs($rider2User)
        ->patchJson(route('delivery.requests.respond', $offers[1]->id), ['action' => 'accepted'])
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted');

    expect(Delivery::where('order_id', $order->id)->firstOrFail()->delivery_partner_id)->toBe($rider2->id);
});

test('Test C: rider timeout expires offer, blocks late acceptance, and automatically cascades to next rider', function () {
    Queue::fake();
    $ctx = setupAutoDispatchFixture();

    [$rider1User, $rider1] = createRider([
        'current_latitude' => 16.8010000,
        'current_longitude' => 96.1500000,
    ]);
    [$rider2User, $rider2] = createRider([
        'current_latitude' => 16.8040000,
        'current_longitude' => 96.1500000,
    ]);

    [, $order] = placeCustomerOrder($ctx['customer'], $ctx['branch'], $ctx['item']);
    $firstOffer = DeliveryRequest::where('order_id', $order->id)->firstOrFail();
    expect($firstOffer->delivery_partner_id)->toBe($rider1->id);

    // Simulate timeout (past 60s TTL)
    $firstOffer->forceFill(['expires_at' => now()->subSeconds(5)])->save();

    // Cascade job expires offer #1 and offers rider #2
    (new CascadeDeliveryDispatchJob($firstOffer->id))->handle(app(DeliveryDispatchService::class));

    expect($firstOffer->refresh()->status)->toBe('expired');

    // Expired offer CANNOT be accepted
    $this->actingAs($rider1User)
        ->patchJson(route('delivery.requests.respond', $firstOffer->id), ['action' => 'accepted'])
        ->assertUnprocessable();

    $secondOffer = DeliveryRequest::where('order_id', $order->id)
        ->where('delivery_partner_id', $rider2->id)
        ->first();

    expect($secondOffer)->not->toBeNull()
        ->and($secondOffer->status)->toBe('pending');
});

test('Test D: no available riders keeps order safely stored and bounded retry offers when rider becomes available with fresh GPS', function () {
    Queue::fake();
    $ctx = setupAutoDispatchFixture();

    // No riders online when customer places order
    [$orderRes, $order] = placeCustomerOrder($ctx['customer'], $ctx['branch'], $ctx['item']);

    expect($order->order_status)->toBe('pending')
        ->and($orderRes->json('dispatch.status'))->toBe('no_riders_available')
        ->and($orderRes->json('dispatch.retrying'))->toBeTrue()
        ->and(DeliveryRequest::where('order_id', $order->id)->count())->toBe(0);

    // Offline rider comes online and sends fresh GPS near pickup branch
    [$riderUser, $rider] = createRider([
        'availability_status' => 'offline',
        'current_latitude' => null,
        'current_longitude' => null,
        'location_updated_at' => null,
    ]);

    $this->actingAs($riderUser)
        ->patchJson(route('delivery.availability.update'), ['availability_status' => 'available'])
        ->assertOk();

    // Still no GPS yet -> no offer
    expect(DeliveryRequest::where('order_id', $order->id)->count())->toBe(0);

    // Rider submits fresh GPS within 5 km -> bounded retry automatically dispatches waiting order
    $this->actingAs($riderUser)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8020000,
            'longitude' => 96.1500000,
            'accuracy_meters' => 15,
            'recorded_at' => now()->toIso8601String(),
        ])
        ->assertOk();

    expect(DeliveryRequest::where('order_id', $order->id)->count())->toBe(1);

    // Sending GPS again does NOT create duplicate active offers
    $this->actingAs($riderUser)
        ->postJson(route('delivery.location.store'), [
            'latitude' => 16.8021000,
            'longitude' => 96.1501000,
            'accuracy_meters' => 15,
            'recorded_at' => now()->toIso8601String(),
        ])
        ->assertOk();

    expect(DeliveryRequest::where('order_id', $order->id)->count())->toBe(1);
});

test('Test E: restaurant rejection cancels assigned delivery, blocks progression, notifies rider & customer, and handles paid refunds idempotently', function () {
    Queue::fake();
    Notification::fake();
    $ctx = setupAutoDispatchFixture();

    [$riderUser, $rider] = createRider([
        'current_latitude' => 16.8010000,
        'current_longitude' => 96.1500000,
    ]);

    [, $order] = placeCustomerOrder($ctx['customer'], $ctx['branch'], $ctx['item'], [
        'payment_method' => 'kbzpay',
        'payment_transaction_id' => 'TXN-DISPATCH-001',
        'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
    ]);

    // Simulate paid digital payment before restaurant rejects
    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    $payment->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
    $order->forceFill(['payment_status' => 'paid'])->save();
    app(\App\Services\DeliveryDispatchService::class)->dispatchNextForOrder($order->refresh());

    $offer = DeliveryRequest::where('order_id', $order->id)->firstOrFail();
    $deliveryId = $this->actingAs($riderUser)
        ->patchJson(route('delivery.requests.respond', $offer->id), ['action' => 'accepted'])
        ->assertOk()
        ->json('delivery.id');

    Notification::fake(); // Reset after assignment notifications

    // Restaurant rejects order
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.orders.status', $order), [
            'status' => 'rejected',
            'remarks' => 'Kitchen out of ingredients',
        ])
        ->assertOk();

    $delivery = Delivery::findOrFail($deliveryId);
    expect($order->refresh()->order_status)->toBe('rejected')
        ->and($delivery->status)->toBe('cancelled')
        ->and($delivery->failure_reason)->toBe('Kitchen out of ingredients');

    // Rider and Customer notified
    Notification::assertSentTo($riderUser, OrderStatusNotification::class);
    Notification::assertSentTo($ctx['customer'], OrderStatusNotification::class);

    // Rider CANNOT continue cancelled delivery
    $this->actingAs($riderUser)
        ->patchJson(route('delivery.deliveries.status', $deliveryId), ['status' => 'picked_up'])
        ->assertUnprocessable();

    // Paid order creates exactly ONE pending refund (idempotent)
    expect(Refund::where('payment_id', $payment->id)->count())->toBe(1)
        ->and(Refund::where('payment_id', $payment->id)->first()->status)->toBe(Refund::STATUS_PENDING);

    app(DeliveryDispatchService::class)->cancelDispatchForOrder($order, $ctx['owner'], 'Duplicate call check');
    expect(Refund::where('payment_id', $payment->id)->count())->toBe(1);
});

test('Test F: customer can view and contact assigned rider during active delivery only, and unauthorized users are blocked', function () {
    Queue::fake();
    $ctx = setupAutoDispatchFixture();
    $otherCustomer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    [$riderUser, $rider] = createRider([
        'name' => 'Ko Rider Contact',
        'phone' => '+959700555666',
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-7788',
        'current_latitude' => 16.8010000,
        'current_longitude' => 96.1500000,
    ]);

    [, $order] = placeCustomerOrder($ctx['customer'], $ctx['branch'], $ctx['item']);
    $offer = DeliveryRequest::where('order_id', $order->id)->firstOrFail();

    $deliveryId = $this->actingAs($riderUser)
        ->patchJson(route('delivery.requests.respond', $offer->id), ['action' => 'accepted'])
        ->assertOk()
        ->json('delivery.id');

    // Owning customer sees rider contact info while delivery is active
    $this->actingAs($ctx['customer'])
        ->getJson(route('orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('is_live', true)
        ->assertJsonPath('partner.name', 'Ko Rider Contact')
        ->assertJsonPath('partner.phone', '+959700555666')
        ->assertJsonPath('partner.vehicle_type', 'motorcycle')
        ->assertJsonPath('partner.vehicle_number', 'YGN-7788');

    // Unauthorized customer is blocked (403)
    $this->actingAs($otherCustomer)
        ->getJson(route('orders.tracking', $order))
        ->assertForbidden();

    // After delivery is cancelled or delivered, rider phone & live info are hidden
    Delivery::findOrFail($deliveryId)->forceFill(['status' => 'delivered'])->save();

    $this->actingAs($ctx['customer'])
        ->getJson(route('orders.tracking', $order))
        ->assertOk()
        ->assertJsonPath('is_live', false)
        ->assertJsonPath('partner.name', null)
        ->assertJsonPath('partner.phone', null)
        ->assertJsonPath('partner.vehicle_number', null)
        ->assertJsonPath('partner.current_latitude', null);
});

test('Test G & H: concurrent acceptance assigns only one rider and admin orders UI removes manual Dispatch Nearby button', function () {
    Queue::fake();
    $ctx = setupAutoDispatchFixture();

    [$rider1User, $rider1] = createRider(['current_latitude' => 16.8010000, 'current_longitude' => 96.1500000]);
    [$rider2User, $rider2] = createRider(['current_latitude' => 16.8020000, 'current_longitude' => 96.1500000]);

    [, $order] = placeCustomerOrder($ctx['customer'], $ctx['branch'], $ctx['item']);
    $offer1 = DeliveryRequest::where('order_id', $order->id)->firstOrFail();

    // Simulate a second competing offer existing simultaneously
    $offer2 = DeliveryRequest::create([
        'order_id' => $order->id,
        'delivery_partner_id' => $rider2->id,
        'status' => 'pending',
        'offered_at' => now(),
        'expires_at' => now()->addSeconds(60),
    ]);

    $this->actingAs($rider1User)
        ->patchJson(route('delivery.requests.respond', $offer1->id), ['action' => 'accepted'])
        ->assertOk();

    $this->actingAs($rider2User)
        ->patchJson(route('delivery.requests.respond', $offer2->id), ['action' => 'accepted'])
        ->assertUnprocessable();

    expect(Delivery::where('order_id', $order->id)->count())->toBe(1)
        ->and($offer2->refresh()->status)->toBe('cancelled');

    // Admin Orders UI no longer renders manual Dispatch Nearby button, while monitoring stays active
    $adminPage = $this->actingAs($ctx['admin'])
        ->get(route('admin.orders.index'))
        ->assertOk();

    expect($adminPage->getContent())->not->toContain('Dispatch Nearby');

    $this->actingAs($ctx['admin'])
        ->get(route('admin.deliveries.monitor'))
        ->assertOk();

    // Scheduled dispatch command exits cleanly
    $this->artisan('delivery:process-dispatch')->assertSuccessful();
});
