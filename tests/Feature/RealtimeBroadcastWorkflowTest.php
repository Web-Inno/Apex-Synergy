<?php

use App\Events\DeliveryLocationUpdated;
use App\Events\DeliveryOfferCreated;
use App\Events\DeliveryOfferUpdated;
use App\Events\DeliveryPartnerAssigned;
use App\Events\OrderStatusUpdated;
use App\Events\PaymentStatusUpdated;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderStatusService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

function seedRealtimeContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $otherUser = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $bikerRoleId = Role::where('slug', 'delivery_partner')->value('id');
    $partner1User = User::factory()->create(['role_id' => $bikerRoleId]);
    $partner1 = DeliveryPartnerProfile::create([
        'user_id' => $partner1User->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8120000,
        'current_longitude' => 96.1520000,
        'location_updated_at' => now(),
    ]);

    $partner2User = User::factory()->create(['role_id' => $bikerRoleId]);
    $partner2 = DeliveryPartnerProfile::create([
        'user_id' => $partner2User->id,
        'vehicle_type' => 'bicycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
        'current_latitude' => 16.8130000,
        'current_longitude' => 96.1530000,
        'location_updated_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Realtime Kitchen',
        'slug' => 'realtime-kitchen',
        'phone' => '09500999888',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Central Branch',
        'slug' => 'realtime-central',
        'phone' => '09500999889',
        'address' => '123 Main Rd',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-RT-'.str()->upper(str()->random(6)),
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 15,
        'commission_amount' => 1500,
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'pending',
        'order_status' => 'pending',
        'recipient_name' => 'Secret Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Secret House No. 42',
        'delivery_latitude' => 16.8100000,
        'delivery_longitude' => 96.1500000,
        'placed_at' => now(),
    ]);

    return compact(
        'admin',
        'customer',
        'owner',
        'otherUser',
        'partner1User',
        'partner1',
        'partner2User',
        'partner2',
        'restaurant',
        'branch',
        'order'
    );
}

test('order status service broadcasts lifecycle transitions and skips invalid ones', function () {
    Event::fake([OrderStatusUpdated::class]);
    $ctx = seedRealtimeContext();
    $service = app(OrderStatusService::class);

    $service->transition($ctx['order'], 'accepted', $ctx['owner']);

    Event::assertDispatched(OrderStatusUpdated::class, function (OrderStatusUpdated $event) use ($ctx) {
        $channels = collect($event->broadcastOn())->map->name->all();
        $payload = $event->broadcastWith();

        return $event->broadcastAs() === 'order.status.updated'
            && $payload['order_id'] === $ctx['order']->id
            && $payload['previous_status'] === 'pending'
            && $payload['order_status'] === 'accepted'
            && isset($payload['updated_at'])
            && in_array("private-orders.{$ctx['order']->id}", $channels, true)
            && in_array("private-restaurants.{$ctx['restaurant']->id}", $channels, true);
    });

    Event::fake([OrderStatusUpdated::class]);

    expect(fn () => $service->transition($ctx['order']->refresh(), 'delivered', $ctx['owner']))
        ->toThrow(InvalidArgumentException::class);

    Event::assertNotDispatched(OrderStatusUpdated::class);
});

test('order status updated event is not dispatched when transaction rolls back', function () {
    Event::fake([OrderStatusUpdated::class]);
    $ctx = seedRealtimeContext();
    $service = app(OrderStatusService::class);

    try {
        DB::transaction(function () use ($service, $ctx) {
            $service->transition($ctx['order'], 'accepted', $ctx['owner']);
            throw new RuntimeException('Simulated rollback');
        });
    } catch (RuntimeException) {
        // Expected rollback.
    }

    expect($ctx['order']->refresh()->order_status)->toBe('pending');
    Event::assertNotDispatched(OrderStatusUpdated::class);
});

test('admin payment update broadcasts payment status updated', function () {
    Event::fake([PaymentStatusUpdated::class, OrderStatusUpdated::class]);
    $ctx = seedRealtimeContext();

    $payment = Payment::create([
        'order_id' => $ctx['order']->id,
        'payment_method' => 'kbzpay',
        'amount' => 12000,
        'status' => 'pending',
    ]);

    $this->actingAs($ctx['admin'])
        ->patchJson("/admin/payments/{$payment->id}/status", ['status' => 'paid'])
        ->assertOk();

    Event::assertDispatched(PaymentStatusUpdated::class, function (PaymentStatusUpdated $event) use ($ctx, $payment) {
        $payload = $event->broadcastWith();
        $channels = collect($event->broadcastOn())->map->name->all();

        return $event->broadcastAs() === 'payment.status.updated'
            && $payload['order_id'] === $ctx['order']->id
            && $payload['payment_id'] === $payment->id
            && $payload['previous_status'] === 'pending'
            && $payload['payment_status'] === 'paid'
            && in_array("private-orders.{$ctx['order']->id}", $channels, true);
    });
});

test('cod delivery completion broadcasts payment status updated and order completion', function () {
    Event::fake([PaymentStatusUpdated::class, OrderStatusUpdated::class]);
    $ctx = seedRealtimeContext();

    $payment = Payment::create([
        'order_id' => $ctx['order']->id,
        'payment_method' => 'cash_on_delivery',
        'amount' => 12000,
        'status' => 'pending',
    ]);

    $ctx['order']->forceFill(['payment_status' => 'pending', 'order_status' => 'on_the_way'])->save();

    $delivery = Delivery::create([
        'order_id' => $ctx['order']->id,
        'tracking_token' => 'TRK-COD-TEST-123456',
        'delivery_partner_id' => $ctx['partner1']->id,
        'status' => 'on_the_way',
        'delivery_earning' => 2000,
        'cash_collected' => 12000,
        'assigned_at' => now(),
    ]);

    $this->actingAs($ctx['partner1User'])
        ->patchJson("/delivery/deliveries/{$delivery->id}/status", ['status' => 'delivered', 'cash_collected' => 12000])
        ->assertOk();

    expect($payment->refresh()->status)->toBe('paid');

    Event::assertDispatched(PaymentStatusUpdated::class, fn (PaymentStatusUpdated $e) => $e->payment->id === $payment->id && $e->previousStatus === 'pending' && $e->newStatus === 'paid');
    Event::assertDispatched(OrderStatusUpdated::class, fn (OrderStatusUpdated $e) => $e->newStatus === 'delivered');
    Event::assertDispatched(OrderStatusUpdated::class, fn (OrderStatusUpdated $e) => $e->newStatus === 'completed');
});

test('manual admin assignment cancels competing pending offers and broadcasts events', function () {
    Event::fake([DeliveryOfferUpdated::class, DeliveryPartnerAssigned::class]);
    $ctx = seedRealtimeContext();
    $ctx['order']->forceFill(['order_status' => 'accepted'])->save();

    $pendingOffer = DeliveryRequest::create([
        'order_id' => $ctx['order']->id,
        'delivery_partner_id' => $ctx['partner2']->id,
        'status' => 'pending',
        'offered_at' => now(),
        'expires_at' => now()->addMinute(),
    ]);

    $this->actingAs($ctx['admin'])
        ->postJson("/admin/orders/{$ctx['order']->id}/assign-delivery", [
            'delivery_partner_id' => $ctx['partner1']->id,
        ])
        ->assertCreated();

    expect($pendingOffer->refresh()->status)->toBe('cancelled');

    Event::assertDispatched(DeliveryOfferUpdated::class, function (DeliveryOfferUpdated $event) use ($pendingOffer) {
        return $event->deliveryRequest->id === $pendingOffer->id
            && $event->previousStatus === 'pending'
            && $event->newStatus === 'cancelled';
    });

    Event::assertDispatched(DeliveryPartnerAssigned::class, function (DeliveryPartnerAssigned $event) use ($ctx) {
        return $event->delivery->order_id === $ctx['order']->id
            && $event->delivery->delivery_partner_id === $ctx['partner1']->id;
    });
});

test('delivery request offer and responses broadcast offer lifecycle events without customer pii', function () {
    Event::fake([DeliveryOfferCreated::class, DeliveryOfferUpdated::class, DeliveryPartnerAssigned::class]);
    $ctx = seedRealtimeContext();
    $ctx['order']->forceFill(['order_status' => 'accepted'])->save();

    $this->actingAs($ctx['admin'])
        ->postJson("/admin/orders/{$ctx['order']->id}/offer-delivery", [
            'delivery_partner_id' => $ctx['partner1']->id,
        ])
        ->assertCreated();

    Event::assertDispatched(DeliveryOfferCreated::class, function (DeliveryOfferCreated $event) {
        $payload = json_encode($event->broadcastWith());

        return $payload !== false
            && ! str_contains($payload, 'Secret House')
            && ! str_contains($payload, '09999888777');
    });

    $rejectedOffer = DeliveryRequest::create([
        'order_id' => $ctx['order']->id,
        'delivery_partner_id' => $ctx['partner1']->id,
        'status' => 'pending',
        'offered_at' => now(),
        'expires_at' => now()->addMinute(),
    ]);

    $this->actingAs($ctx['partner1User'])
        ->patchJson("/delivery/requests/{$rejectedOffer->id}/respond", ['action' => 'rejected'])
        ->assertOk();

    Event::assertDispatched(DeliveryOfferUpdated::class, fn (DeliveryOfferUpdated $e) => $e->deliveryRequest->id === $rejectedOffer->id && $e->newStatus === 'rejected');

    $expiredOffer = DeliveryRequest::create([
        'order_id' => $ctx['order']->id,
        'delivery_partner_id' => $ctx['partner1']->id,
        'status' => 'pending',
        'offered_at' => now()->subMinutes(5),
        'expires_at' => now()->subSecond(),
    ]);

    $this->actingAs($ctx['partner1User'])
        ->patchJson("/delivery/requests/{$expiredOffer->id}/respond", ['action' => 'accepted'])
        ->assertStatus(422);

    Event::assertDispatched(DeliveryOfferUpdated::class, fn (DeliveryOfferUpdated $e) => $e->deliveryRequest->id === $expiredOffer->id && $e->newStatus === 'expired');

    $winningOffer = DeliveryRequest::create([
        'order_id' => $ctx['order']->id,
        'delivery_partner_id' => $ctx['partner1']->id,
        'status' => 'pending',
        'offered_at' => now(),
        'expires_at' => now()->addMinute(),
    ]);
    $losingOffer = DeliveryRequest::create([
        'order_id' => $ctx['order']->id,
        'delivery_partner_id' => $ctx['partner2']->id,
        'status' => 'pending',
        'offered_at' => now(),
        'expires_at' => now()->addMinute(),
    ]);

    $this->actingAs($ctx['partner1User'])
        ->patchJson("/delivery/requests/{$winningOffer->id}/respond", ['action' => 'accepted'])
        ->assertOk();

    Event::assertDispatched(DeliveryOfferUpdated::class, fn (DeliveryOfferUpdated $e) => $e->deliveryRequest->id === $winningOffer->id && $e->newStatus === 'accepted');
    Event::assertDispatched(DeliveryOfferUpdated::class, fn (DeliveryOfferUpdated $e) => $e->deliveryRequest->id === $losingOffer->id && $e->newStatus === 'cancelled');
});

test('private broadcast channels enforce role, ownership, and dispatch permission', function () {
    $ctx = seedRealtimeContext();

    // Activate reverb driver with dummy in-memory test credentials so /broadcasting/auth executes channel callbacks.
    config()->set('broadcasting.default', 'reverb');
    config()->set('broadcasting.connections.reverb.key', 'test-key');
    config()->set('broadcasting.connections.reverb.secret', 'test-secret');
    config()->set('broadcasting.connections.reverb.app_id', 'test-app');
    Broadcast::forgetDrivers();
    require base_path('routes/channels.php');

    // Admin with no deliveries.assign permission (fresh role) must be rejected on dispatch.admin
    $limitedAdminRole = Role::create([
        'name' => 'Limited Admin',
        'slug' => 'limited_admin',
    ]);
    $limitedAdmin = User::factory()->create(['role_id' => $limitedAdminRole->id]);

    $this->actingAs($ctx['admin'])
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-dispatch.admin',
        ])
        ->assertOk();

    $this->actingAs($limitedAdmin)
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-dispatch.admin',
        ])
        ->assertForbidden();

    $this->actingAs($ctx['otherUser'])
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-orders.{$ctx['order']->id}",
        ])
        ->assertForbidden();

    $this->actingAs($ctx['customer'])
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-orders.{$ctx['order']->id}",
        ])
        ->assertOk();

    $this->actingAs($ctx['owner'])
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-restaurants.{$ctx['restaurant']->id}",
        ])
        ->assertOk();

    $this->actingAs($ctx['otherUser'])
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-restaurants.{$ctx['restaurant']->id}",
        ])
        ->assertForbidden();

    $this->actingAs($ctx['partner1User'])
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-delivery-partners.{$ctx['partner1']->id}",
        ])
        ->assertOk();

    $this->actingAs($ctx['partner2User'])
        ->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => "private-delivery-partners.{$ctx['partner1']->id}",
        ])
        ->assertForbidden();
});

test('courier location updates broadcast only for active deliveries and not completed ones', function () {
    Event::fake([DeliveryLocationUpdated::class]);
    $ctx = seedRealtimeContext();

    $activeDelivery = Delivery::create([
        'order_id' => $ctx['order']->id,
        'tracking_token' => 'TRK-ACTIVE-GPS-001',
        'delivery_partner_id' => $ctx['partner1']->id,
        'status' => 'on_the_way',
        'delivery_earning' => 2000,
        'cash_collected' => 0,
        'assigned_at' => now(),
    ]);

    $this->actingAs($ctx['partner1User'])
        ->postJson('/delivery/location', [
            'latitude' => 16.8150000,
            'longitude' => 96.1550000,
            'accuracy_meters' => 12.5,
            'recorded_at' => now()->toIso8601String(),
            'tracking_code' => $activeDelivery->tracking_token,
        ])
        ->assertOk();

    Event::assertDispatched(DeliveryLocationUpdated::class, function (DeliveryLocationUpdated $event) use ($activeDelivery, $ctx) {
        $payload = $event->broadcastWith();
        $channels = collect($event->broadcastOn())->map->name->all();

        return $event->broadcastAs() === 'delivery.location.updated'
            && $payload['delivery_id'] === $activeDelivery->id
            && $payload['order_id'] === $ctx['order']->id
            && $payload['accuracy_meters'] === 12.5
            && $channels === ["private-orders.{$ctx['order']->id}"];
    });

    $activeDelivery->forceFill(['status' => 'delivered', 'delivered_at' => now()])->save();
    Event::fake([DeliveryLocationUpdated::class]);

    $this->actingAs($ctx['partner1User'])
        ->postJson('/delivery/location', [
            'latitude' => 16.8160000,
            'longitude' => 96.1560000,
            'tracking_code' => $activeDelivery->tracking_token,
        ])
        ->assertStatus(422);

    Event::assertNotDispatched(DeliveryLocationUpdated::class);
});
