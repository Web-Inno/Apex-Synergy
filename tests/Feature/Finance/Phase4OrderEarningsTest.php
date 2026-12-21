<?php

use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Finance\OrderEarningsService;
use App\Services\OrderStatusService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('posts balanced restaurant, commission, rider, and delivery margin ledger entries on order completion idempotently', function () {
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();
    $riderRole = Role::where('slug', 'delivery_partner')->firstOrFail();

    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);
    $rider = User::factory()->create(['role_id' => $riderRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Earnings Kitchen',
        'slug' => 'earnings-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 12.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'earnings-kitchen-main',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.8409,
        'longitude' => 96.1735,
        'approval_status' => 'approved',
        'is_online' => true,
        'delivery_radius_km' => 5,
    ]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-1111',
        'verification_status' => 'approved',
        'is_available' => true,
    ]);

    $order = Order::create([
        'order_number' => 'ORD-EARN-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 20000,
        'delivery_fee' => 2500,
        'total_amount' => 22500,
        'commission_rate' => 12.00,
        'commission_amount' => 2400,
        'restaurant_earning' => 17600,
        'order_status' => 'delivered',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Yangon',
    ]);

    Payment::create([
        'order_id' => $order->id,
        'payment_method' => 'kbzpay',
        'amount' => 22500,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    Delivery::create([
        'order_id' => $order->id,
        'delivery_partner_id' => $partner->id,
        'tracking_token' => 'trk_earn_001',
        'delivery_earning' => 1800,
        'distance_km' => 3.5,
        'status' => 'delivered',
        'assigned_at' => now()->subMinutes(20),
        'accepted_at' => now()->subMinutes(18),
        'picked_up_at' => now()->subMinutes(12),
        'delivered_at' => now(),
    ]);

    app(OrderStatusService::class)->transition($order, 'completed', $rider, 'Completed');
    // Re-running must remain idempotent
    app(OrderEarningsService::class)->postCompletionEarnings($order->refresh(), $rider->id);

    $order->refresh();
    expect((float) $order->restaurant_earning)->toBe(17600.0)
        ->and((float) $order->rider_earning)->toBe(1800.0)
        ->and((float) $order->delivery_margin)->toBe(700.0);

    expect(FinancialTransaction::where('order_id', $order->id)->count())->toBe(4);

    $restTx = FinancialTransaction::where('idempotency_key', 'order:'.$order->id.':restaurant_earning')->first();
    $commTx = FinancialTransaction::where('idempotency_key', 'order:'.$order->id.':commission')->first();
    $riderTx = FinancialTransaction::where('idempotency_key', 'order:'.$order->id.':rider_earning')->first();
    $marginTx = FinancialTransaction::where('idempotency_key', 'order:'.$order->id.':delivery_margin')->first();

    expect((float) $restTx->amount)->toBe(17600.0)
        ->and((float) $commTx->amount)->toBe(2400.0)
        ->and((float) $riderTx->amount)->toBe(1800.0)
        ->and((float) $marginTx->amount)->toBe(700.0);

    // Earnings endpoints return ledger-backed balances
    $this->actingAs($owner)
        ->getJson(route('restaurant.earnings'))
        ->assertOk()
        ->assertJsonPath('data.completed_orders', 1)
        ->assertJsonPath('data.gross_sales', 20000)
        ->assertJsonPath('data.platform_commission', 2400)
        ->assertJsonPath('data.net_earnings', 17600)
        ->assertJsonPath('data.posted_ledger_earnings', 17600)
        ->assertJsonPath('data.pending_payout', 17600);

    $this->actingAs($rider)
        ->getJson(route('delivery.earnings'))
        ->assertOk()
        ->assertJsonPath('data.completed_deliveries', 1)
        ->assertJsonPath('data.total_earnings', 1800)
        ->assertJsonPath('data.posted_ledger_earnings', 1800)
        ->assertJsonPath('data.pending_payout', 1800);
});
