<?php

use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Finance\OrderEarningsService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('records balanced refund and restaurant clawback ledger entries when processing a refund', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Refund Kitchen',
        'slug' => 'refund-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'refund-kitchen-main',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.8409,
        'longitude' => 96.1735,
        'approval_status' => 'approved',
        'is_online' => true,
        'delivery_radius_km' => 5,
    ]);

    $order = Order::create([
        'order_number' => 'ORD-RFD-001',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 15.00,
        'commission_amount' => 1500,
        'restaurant_earning' => 8500,
        'order_status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'kbzpay',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09999888777',
        'delivery_address' => 'Yangon',
    ]);

    $payment = Payment::create([
        'order_id' => $order->id,
        'payment_method' => 'kbzpay',
        'amount' => 12000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    app(OrderEarningsService::class)->postCompletionEarnings($order, $admin->id);

    $refundRes = $this->actingAs($admin)
        ->postJson(route('admin.refunds.store', $payment), [
            'amount' => 6000,
            'reason' => 'Missing half the items',
        ])
        ->assertCreated();

    $refundId = $refundRes->json('data.id');

    $this->actingAs($admin)
        ->patchJson(route('admin.refunds.process', $refundId), [
            'status' => Refund::STATUS_PROCESSED,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', Refund::STATUS_PROCESSED);

    $refundTx = FinancialTransaction::where('idempotency_key', 'refund:'.$refundId.':processed')->first();
    $clawbackTx = FinancialTransaction::where('idempotency_key', 'refund:'.$refundId.':restaurant_clawback')->first();

    expect($refundTx)->not->toBeNull()
        ->and($refundTx->transaction_type)->toBe(FinancialTransaction::TYPE_REFUND)
        ->and((float) $refundTx->amount)->toBe(6000.0)
        ->and((float) $refundTx->journalEntry->lines->sum('debit'))->toBe(6000.0)
        ->and((float) $refundTx->journalEntry->lines->sum('credit'))->toBe(6000.0)
        ->and($clawbackTx)->not->toBeNull()
        ->and($clawbackTx->transaction_type)->toBe(FinancialTransaction::TYPE_ADJUSTMENT)
        ->and((float) $clawbackTx->amount)->toBe(-4250.0);
});
