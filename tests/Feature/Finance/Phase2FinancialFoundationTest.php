<?php

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Finance\CommissionService;
use App\Services\Finance\FinancialLedgerService;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(SubscriptionPlanSeeder::class);

    SubscriptionPlan::updateOrCreate(['slug' => 'basic'], [
        'name' => 'Basic',
        'price' => 0,
        'commission_rate' => 15.00,
        'billing_cycle' => 'monthly',
        'is_lifetime' => false,
        'max_branches' => 1,
        'max_menu_items' => 30,
        'is_active' => true,
    ]);
    SubscriptionPlan::updateOrCreate(['slug' => 'standard'], [
        'name' => 'Standard',
        'price' => 30000,
        'commission_rate' => 12.00,
        'billing_cycle' => 'monthly',
        'is_lifetime' => false,
        'max_branches' => 3,
        'max_menu_items' => 100,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
    ]);
    SubscriptionPlan::updateOrCreate(['slug' => 'premium'], [
        'name' => 'Premium',
        'price' => 75000,
        'commission_rate' => 8.00,
        'billing_cycle' => 'monthly',
        'is_lifetime' => false,
        'max_branches' => 10,
        'max_menu_items' => null,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
        'priority_support' => true,
    ]);
});

it('resolves commission rates by subscription plan tier and calculates integer-safe earnings', function () {
    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $service = app(CommissionService::class);

    $standardPlan = SubscriptionPlan::where('slug', 'standard')->firstOrFail();
    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $standardPlan->id,
        'status' => 'active',
        'max_branches_snapshot' => $standardPlan->max_branches,
        'max_menu_items_snapshot' => $standardPlan->max_menu_items,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $snapshot = $service->snapshotForRestaurantOrder($restaurant, 25000, 0, 2000, 1500);

    expect($snapshot['subscription_plan_id'])->toBe($standardPlan->id)
        ->and($snapshot['rate_source'])->toBe('subscription_plan')
        ->and($snapshot['commission_rate'])->toBe(12.0)
        ->and($snapshot['commission_amount'])->toBe(3000.0)
        ->and($snapshot['restaurant_earning'])->toBe(22000.0)
        ->and($snapshot['delivery_margin'])->toBe(500.0);

    // Upgrade to Premium (8%)
    $subscription->update(['status' => 'expired', 'ends_at' => now()->subMinute()]);
    $premiumPlan = SubscriptionPlan::where('slug', 'premium')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $premiumPlan->id,
        'status' => 'active',
        'max_branches_snapshot' => $premiumPlan->max_branches,
        'max_menu_items_snapshot' => $premiumPlan->max_menu_items,
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addMonth(),
    ]);

    $premiumSnapshot = $service->snapshotForRestaurantOrder($restaurant, 25000);
    expect($premiumSnapshot['commission_rate'])->toBe(8.0)
        ->and($premiumSnapshot['commission_amount'])->toBe(2000.0)
        ->and($premiumSnapshot['restaurant_earning'])->toBe(23000.0);
});

it('gives precedence to admin-approved restaurant commission override over subscription plan', function () {
    $admin = User::factory()->create();
    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'VIP Kitchen',
        'slug' => 'vip-kitchen',
        'phone' => '09111222444',
        'commission_rate' => 15.00,
        'commission_rate_override' => 6.50,
        'commission_override_approved_by' => $admin->id,
        'commission_override_approved_at' => now(),
        'approval_status' => 'approved',
    ]);

    $basicPlan = SubscriptionPlan::where('slug', 'basic')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $basicPlan->id,
        'status' => 'active',
        'max_branches_snapshot' => $basicPlan->max_branches,
        'max_menu_items_snapshot' => $basicPlan->max_menu_items,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $snapshot = app(CommissionService::class)->snapshotForRestaurantOrder($restaurant, 10000);

    expect($snapshot['rate_source'])->toBe('restaurant_override')
        ->and($snapshot['commission_rate'])->toBe(6.5)
        ->and($snapshot['commission_amount'])->toBe(650.0)
        ->and($snapshot['restaurant_earning'])->toBe(9350.0);
});

it('preserves historical order commission snapshots when plan rates change later', function () {
    $customer = User::factory()->create();
    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Snapshot Bistro',
        'slug' => 'snapshot-bistro',
        'phone' => '09111222555',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'snapshot-bistro-main',
        'phone' => '09111222555',
        'address' => 'Yangon',
        'latitude' => 16.8409,
        'longitude' => 96.1735,
        'approval_status' => 'approved',
        'is_online' => true,
        'delivery_radius_km' => 5,
    ]);

    $standardPlan = SubscriptionPlan::where('slug', 'standard')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $standardPlan->id,
        'status' => 'active',
        'max_branches_snapshot' => $standardPlan->max_branches,
        'max_menu_items_snapshot' => $standardPlan->max_menu_items,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $snapshot = app(CommissionService::class)->snapshotForRestaurantOrder($restaurant, 20000);

    $order = Order::create([
        'order_number' => 'ORD-HIST-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subscription_plan_id' => $snapshot['subscription_plan_id'],
        'subtotal' => 20000,
        'delivery_fee' => 1500,
        'total_amount' => 21500,
        'commission_rate' => $snapshot['commission_rate'],
        'commission_amount' => $snapshot['commission_amount'],
        'restaurant_earning' => $snapshot['restaurant_earning'],
        'rider_earning' => 0,
        'delivery_margin' => 1500,
        'order_status' => 'pending',
        'payment_status' => 'unpaid',
        'payment_method' => 'cash_on_delivery',
        'recipient_name' => 'Tester',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Yangon',
    ]);

    // Later plan commission rate & restaurant override change
    $standardPlan->update(['commission_rate' => 20.00]);
    $restaurant->update(['commission_rate_override' => 5.00]);

    $order->refresh();
    expect((float) $order->commission_rate)->toBe(12.0)
        ->and((float) $order->commission_amount)->toBe(2400.0)
        ->and((float) $order->restaurant_earning)->toBe(17600.0);
});

it('records balanced double-entry ledger transactions idempotently and enforces immutability', function () {
    $ledger = app(FinancialLedgerService::class);
    $user = User::factory()->create();

    // Unbalanced entry must be rejected
    expect(fn () => $ledger->record([
        'user_id' => $user->id,
        'transaction_type' => FinancialTransaction::TYPE_COMMISSION,
        'amount' => 1200,
    ], [
        ['account_code' => '1010', 'account_name' => 'Platform Clearing', 'debit' => 1200],
        ['account_code' => '4010', 'account_name' => 'Commission Revenue', 'credit' => 1000],
    ]))->toThrow(InvalidArgumentException::class);

    // Balanced idempotent entry
    $tx1 = $ledger->record([
        'user_id' => $user->id,
        'transaction_type' => FinancialTransaction::TYPE_COMMISSION,
        'amount' => 1200,
        'idempotency_key' => 'order:99:commission',
        'description' => 'Order commission',
    ], [
        ['account_code' => '1010', 'account_name' => 'Platform Clearing', 'debit' => 1200],
        ['account_code' => '4010', 'account_name' => 'Commission Revenue', 'credit' => 1200],
    ]);

    $tx2 = $ledger->record([
        'user_id' => $user->id,
        'transaction_type' => FinancialTransaction::TYPE_COMMISSION,
        'amount' => 1200,
        'idempotency_key' => 'order:99:commission',
        'description' => 'Duplicate retry',
    ], [
        ['account_code' => '1010', 'account_name' => 'Platform Clearing', 'debit' => 1200],
        ['account_code' => '4010', 'account_name' => 'Commission Revenue', 'credit' => 1200],
    ]);

    expect($tx1->id)->toBe($tx2->id)
        ->and(FinancialTransaction::count())->toBe(1)
        ->and($tx1->journalEntry->lines)->toHaveCount(2);

    // Direct mutation or delete of posted transaction is blocked
    expect(fn () => $tx1->update(['amount' => 9999]))->toThrow(LogicException::class);
    expect(fn () => $tx1->delete())->toThrow(LogicException::class);

    // Reversal creates an offsetting entry and balanced reversed journal
    $reversal = $ledger->reverse($tx1, 'Order cancelled', $user->id);
    $tx1->refresh();

    expect($tx1->status)->toBe(FinancialTransaction::STATUS_REVERSED)
        ->and($reversal->transaction_type)->toBe(FinancialTransaction::TYPE_ADJUSTMENT)
        ->and((float) $reversal->amount)->toBe(-1200.0)
        ->and($reversal->reversed_transaction_id)->toBe($tx1->id)
        ->and((float) $reversal->journalEntry->lines->sum('debit'))->toBe(1200.0)
        ->and((float) $reversal->journalEntry->lines->sum('credit'))->toBe(1200.0);
});
