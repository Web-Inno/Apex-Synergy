<?php

use App\Events\DeliveryOfferCreated;
use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Models\DeliveryPartnerProfile;
use App\Models\DeliveryRequest;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('broadcasts OrderPlaced on dispatch.admin with minimal non-PII payload', function () {
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Sound Kitchen',
        'slug' => 'sound-kitchen',
        'phone' => '09111222333',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'sound-kitchen-main',
        'phone' => '09111222334',
        'address' => 'Yangon',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-SOUND-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 12,
        'commission_amount' => 1200,
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'unpaid',
        'order_status' => 'pending',
        'recipient_name' => 'Secret Customer Name',
        'recipient_phone' => '+959999888777',
        'delivery_address' => 'Secret Street 123',
        'placed_at' => now(),
    ]);

    $event = new OrderPlaced($order, $restaurant->id);
    $channelNames = array_map(fn (PrivateChannel $ch) => $ch->name, $event->broadcastOn());

    expect($channelNames)->toContain("private-restaurants.{$restaurant->id}")
        ->and($channelNames)->toContain("private-orders.{$order->id}")
        ->and($channelNames)->toContain('private-dispatch.admin');

    $payload = $event->broadcastWith();
    expect($payload)->toHaveKeys(['order_id', 'order_number', 'order_status', 'restaurant_branch_id', 'total_amount'])
        ->and($payload['order_id'])->toBe($order->id)
        ->and($payload)->not->toHaveKey('recipient_name')
        ->and($payload)->not->toHaveKey('recipient_phone')
        ->and($payload)->not->toHaveKey('delivery_address');

    $statusEvent = new OrderStatusUpdated($order, $restaurant->id, 'pending', 'accepted', now()->toIso8601String());
    $statusPayload = $statusEvent->broadcastWith();
    expect($statusPayload['order_id'])->toBe($order->id)
        ->and($statusPayload['order_status'])->toBe('accepted')
        ->and($statusPayload)->not->toHaveKey('status');
});

it('authorizes dispatch.admin channel only for permitted admins', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $callback = \Illuminate\Support\Facades\Broadcast::getChannels()['dispatch.admin'] ?? null;
    expect($callback)->toBeCallable()
        ->and($callback($admin))->toBeTrue()
        ->and($callback($customer))->toBeFalse()
        ->and($callback($owner))->toBeFalse();
});

it('renders sound toggle and fixes rider onDeliveryOfferCreated callback across panels', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $rider = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Panel Kitchen',
        'slug' => 'panel-kitchen',
        'phone' => '09111222335',
        'approval_status' => 'approved',
    ]);

    DeliveryPartnerProfile::create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorbike',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('initAdmin', false)
        ->assertSee('orderAlerts', false);

    $this->actingAs($owner)
        ->get(route('restaurant.dashboard'))
        ->assertOk()
        ->assertSee('initRestaurant', false)
        ->assertSee('orderAlerts', false);

    $this->actingAs($rider)
        ->get(route('delivery.requests.index'))
        ->assertOk()
        ->assertSee('initRider', false)
        ->assertSee('onDeliveryOfferCreated', false)
        ->assertDontSee('onRequestCreated', false);
});
