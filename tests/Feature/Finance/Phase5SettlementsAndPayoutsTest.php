<?php

use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\Settlement;
use App\Models\User;
use App\Services\Finance\FinancialLedgerService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('generates weekly restaurant settlements and monthly rider payouts without double-settling and posts payout ledger entries', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();
    $riderRole = Role::where('slug', 'delivery_partner')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);
    $rider = User::factory()->create(['role_id' => $riderRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Weekly Payout Kitchen',
        'slug' => 'weekly-payout-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-2222',
        'verification_status' => 'approved',
        'is_available' => true,
    ]);

    $ledger = app(FinancialLedgerService::class);
    $postedAt = now()->subDays(2);

    $ledger->record([
        'restaurant_profile_id' => $restaurant->id,
        'transaction_type' => FinancialTransaction::TYPE_RESTAURANT_EARNING,
        'amount' => 17000,
        'idempotency_key' => 'test:rest:earn:1',
        'posted_at' => $postedAt,
    ]);

    $ledger->record([
        'user_id' => $rider->id,
        'rider_id' => $rider->id,
        'transaction_type' => FinancialTransaction::TYPE_RIDER_EARNING,
        'amount' => 3500,
        'idempotency_key' => 'test:rider:earn:1',
        'posted_at' => $postedAt,
    ]);

    $periodStart = now()->subDays(7)->toDateString();
    $periodEnd = now()->toDateString();

    // 1. Generate weekly restaurant settlements
    $this->actingAs($admin)
        ->postJson(route('admin.settlements.generate-weekly-restaurants'), [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ])
        ->assertCreated()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('data.0.amount', '17000.00');

    // Re-running generation for same period must NOT double-settle
    $this->actingAs($admin)
        ->postJson(route('admin.settlements.generate-weekly-restaurants'), [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ])
        ->assertCreated()
        ->assertJsonPath('count', 0);

    // 2. Generate monthly rider payouts
    $this->actingAs($admin)
        ->postJson(route('admin.settlements.generate-monthly-riders'), [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ])
        ->assertCreated()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('data.0.amount', '3500.00');

    // 3. Process both settlements -> posts TYPE_SETTLEMENT_PAYOUT ledger entries
    $restSettlement = Settlement::where('settlement_type', Settlement::TYPE_RESTAURANT_PAYOUT)->firstOrFail();
    $riderSettlement = Settlement::where('settlement_type', Settlement::TYPE_BIKER_PAYOUT)->firstOrFail();

    $this->actingAs($admin)
        ->patchJson(route('admin.settlements.process', $restSettlement), [
            'status' => Settlement::STATUS_PROCESSED,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', Settlement::STATUS_PROCESSED);

    $this->actingAs($admin)
        ->patchJson(route('admin.settlements.process', $riderSettlement), [
            'status' => Settlement::STATUS_PROCESSED,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', Settlement::STATUS_PROCESSED);

    $restPayoutTx = FinancialTransaction::where('idempotency_key', 'settlement:'.$restSettlement->id.':payout')->first();
    $riderPayoutTx = FinancialTransaction::where('idempotency_key', 'settlement:'.$riderSettlement->id.':payout')->first();

    expect($restPayoutTx)->not->toBeNull()
        ->and($restPayoutTx->transaction_type)->toBe(FinancialTransaction::TYPE_SETTLEMENT_PAYOUT)
        ->and((float) $restPayoutTx->amount)->toBe(17000.0)
        ->and($riderPayoutTx)->not->toBeNull()
        ->and($riderPayoutTx->transaction_type)->toBe(FinancialTransaction::TYPE_SETTLEMENT_PAYOUT)
        ->and((float) $riderPayoutTx->amount)->toBe(3500.0);

    // 4. Partners can view their own settlements
    $this->actingAs($owner)
        ->getJson(route('restaurant.settlements.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data.data');

    $this->actingAs($rider)
        ->getJson(route('delivery.settlements.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data.data');
});
