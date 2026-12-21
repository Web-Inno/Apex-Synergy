<?php

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\Settlement;
use App\Models\User;
use App\Services\Finance\CheckoutCalculationService;
use App\Services\Finance\OrderEarningsService;
use App\Services\Finance\RefundLedgerService;
use App\Services\Finance\SettlementGenerationService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('nets negative refund clawbacks into restaurant settlements and carries forward post-payout clawbacks without double-settling', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Clawback Kitchen',
        'slug' => 'clawback-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'clawback-main',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.805,
        'longitude' => 96.150,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $order1 = Order::create([
        'order_number' => 'ORD-CB-1',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 15.0,
        'commission_amount' => 1500,
        'restaurant_earning' => 8500,
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Tester',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);

    $payment1 = Payment::create([
        'order_id' => $order1->id,
        'payment_method' => 'kbzpay',
        'amount' => 12000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    app(OrderEarningsService::class)->postCompletionEarnings($order1, $admin->id);

    // 50% refund before settlement -> -4250 clawback
    $refund = Refund::create([
        'payment_id' => $payment1->id,
        'amount' => 6000,
        'reason' => 'Missing items',
        'status' => Refund::STATUS_PROCESSED,
        'requested_by' => $admin->id,
        'processed_by' => $admin->id,
        'processed_at' => now(),
    ]);
    app(RefundLedgerService::class)->recordRefundProcessed($refund, $payment1, $order1, $admin->id);

    $generator = app(SettlementGenerationService::class);
    $created = $generator->generateWeeklyRestaurantSettlements(
        CarbonImmutable::now()->subDay()->startOfDay(),
        CarbonImmutable::now()->endOfDay()
    );

    expect($created)->toHaveCount(1)
        ->and((float) $created->first()->amount)->toBe(4250.0); // 8500 - 4250

    // Re-running must not double-settle
    $secondRun = $generator->generateWeeklyRestaurantSettlements(
        CarbonImmutable::now()->subDay()->startOfDay(),
        CarbonImmutable::now()->endOfDay()
    );
    expect($secondRun)->toHaveCount(0);

    // Simulate post-payout refund on order2: settlement generated first, then refunded, then carried into next week
    $order2 = Order::create([
        'order_number' => 'ORD-CB-2',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 15.0,
        'commission_amount' => 1500,
        'restaurant_earning' => 8500,
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Tester',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);
    $payment2 = Payment::create(['order_id' => $order2->id, 'payment_method' => 'kbzpay', 'amount' => 12000, 'status' => 'paid', 'paid_at' => now()]);
    app(OrderEarningsService::class)->postCompletionEarnings($order2, $admin->id);

    $w1 = $generator->generateWeeklyRestaurantSettlements(CarbonImmutable::now()->subDay()->startOfDay(), CarbonImmutable::now()->endOfDay());
    expect((float) $w1->first()->amount)->toBe(8500.0);

    // Refund order2 AFTER payout -> creates -4250 adjustment; net is <= 0 so no negative settlement is created
    $refund2 = Refund::create(['payment_id' => $payment2->id, 'amount' => 6000, 'reason' => 'Post-payout refund', 'status' => Refund::STATUS_PROCESSED, 'requested_by' => $admin->id, 'processed_by' => $admin->id, 'processed_at' => now()]);
    app(RefundLedgerService::class)->recordRefundProcessed($refund2, $payment2, $order2, $admin->id);

    $afterRefund = $generator->generateWeeklyRestaurantSettlements(CarbonImmutable::now()->subDay()->startOfDay(), CarbonImmutable::now()->endOfDay());
    expect($afterRefund)->toHaveCount(0);

    // Next order earning nets against carried-forward -4250 clawback
    $order3 = Order::create([
        'order_number' => 'ORD-CB-3',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 15.0,
        'commission_amount' => 1500,
        'restaurant_earning' => 8500,
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Tester',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);
    app(OrderEarningsService::class)->postCompletionEarnings($order3, $admin->id);

    $nextWeek = $generator->generateWeeklyRestaurantSettlements(CarbonImmutable::now()->subDay()->startOfDay(), CarbonImmutable::now()->endOfDay());
    expect($nextWeek)->toHaveCount(1)
        ->and((float) $nextWeek->first()->amount)->toBe(4250.0);
});

it('preserves legitimate zero restaurant earnings and zero commission base on fully discounted orders', function () {
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Zero Earning Kitchen',
        'slug' => 'zero-earning-kitchen',
        'phone' => '09111222444',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'zero-earning-main',
        'phone' => '09111222444',
        'address' => 'Yangon',
        'latitude' => 16.805,
        'longitude' => 96.150,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    // 100% restaurant-funded discount on 10,000 subtotal with commission_base_subtotal = 0.0
    $calc = app(CheckoutCalculationService::class)->calculate(
        $restaurant,
        10000.0,
        2000.0,
        10000.0,
        0.0,
        10000.0,
        0.0
    );

    expect($calc['commission_amount'])->toBe(0.0)
        ->and($calc['restaurant_earning'])->toBe(0.0)
        ->and($calc['total_amount'])->toBe(2000.0);

    $order = Order::create([
        'order_number' => 'ORD-ZERO-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'discount_amount' => 10000,
        'total_amount' => 2000,
        'commission_rate' => 15.0,
        'commission_amount' => 0,
        'restaurant_earning' => 0,
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Tester',
        'recipient_phone' => '09111222444',
        'delivery_address' => 'Yangon',
    ]);

    $posted = app(OrderEarningsService::class)->postCompletionEarnings($order);

    expect((float) $order->refresh()->restaurant_earning)->toBe(0.0)
        ->and($posted['restaurant_earning'])->toBeNull()
        ->and(FinancialTransaction::where('order_id', $order->id)->where('transaction_type', FinancialTransaction::TYPE_RESTAURANT_EARNING)->exists())->toBeFalse();
});
