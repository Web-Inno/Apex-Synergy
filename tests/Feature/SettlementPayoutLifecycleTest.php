<?php

use App\Models\CodRemittance;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PayoutAccount;
use App\Models\PayoutExecution;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\Settlement;
use App\Models\SettlementSetting;
use App\Models\User;
use App\Services\Finance\SettlementCycleService;
use App\Services\Finance\SettlementReconciliationService;
use Carbon\CarbonImmutable;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettlementSettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

function seedSettlementLifecycleContext(): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(PaymentMethodSeeder::class);
    test()->seed(SettlementSettingSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $bikerUser = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Cycle Kitchen',
        'slug' => 'cycle-kitchen',
        'phone' => '09500777111',
        'approval_status' => 'approved',
    ]);

    $biker = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $kbz = PaymentMethod::where('code', 'kbzpay')->firstOrFail();

    $restAccount = PayoutAccount::create([
        'owner_type' => RestaurantProfile::class,
        'owner_id' => $restaurant->id,
        'payment_method_id' => $kbz->id,
        'account_holder_name' => 'Cycle Kitchen Owner',
        'receiving_phone' => '+959111222333',
        'verification_status' => PayoutAccount::STATUS_APPROVED,
        'is_active' => true,
        'is_default' => true,
    ]);

    $bikerAccount = PayoutAccount::create([
        'owner_type' => DeliveryPartnerProfile::class,
        'owner_id' => $biker->id,
        'payment_method_id' => $kbz->id,
        'account_holder_name' => 'Cycle Rider',
        'receiving_phone' => '+959444555666',
        'verification_status' => PayoutAccount::STATUS_APPROVED,
        'is_active' => true,
        'is_default' => true,
    ]);

    return compact('admin', 'customer', 'owner', 'bikerUser', 'restaurant', 'biker', 'restAccount', 'bikerAccount');
}

test('restaurant can select daily/weekly/monthly, biker cannot select daily, and disabled frequencies are rejected', function () {
    $ctx = seedSettlementLifecycleContext();

    // Restaurant selects daily -> accepted for next cycle
    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.settlements.preference'), ['frequency' => 'daily'])
        ->assertOk()
        ->assertJsonPath('data.pending_frequency', 'daily');

    // Biker cannot select daily -> 422
    $this->actingAs($ctx['bikerUser'])
        ->patchJson(route('delivery.settlements.preference'), ['frequency' => 'daily'])
        ->assertStatus(422);

    // Biker selects weekly -> accepted
    $this->actingAs($ctx['bikerUser'])
        ->patchJson(route('delivery.settlements.preference'), ['frequency' => 'weekly'])
        ->assertOk()
        ->assertJsonPath('data.pending_frequency', 'weekly');

    // Admin disables restaurant monthly -> restaurant cannot switch to monthly
    $monthlySetting = SettlementSetting::where('recipient_type', 'restaurant')->where('frequency', 'monthly')->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.settlement-settings.update', $monthlySetting), ['is_enabled' => false])
        ->assertOk();

    $this->actingAs($ctx['owner'])
        ->patchJson(route('restaurant.settlements.preference'), ['frequency' => 'monthly'])
        ->assertStatus(422);
});

test('settlement cycles calculate ledger amounts, enforce minimum thresholds, block unremitted COD, and prevent duplicates', function () {
    $ctx = seedSettlementLifecycleContext();

    // Seed restaurant earning (30,000) + refund clawback adjustment (-5,000) = 25,000 net
    $postedAt = CarbonImmutable::now()->subDay()->startOfDay()->addHours(10);
    FinancialTransaction::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'transaction_type' => FinancialTransaction::TYPE_RESTAURANT_EARNING,
        'amount' => 30000,
        'currency' => 'MMK',
        'status' => FinancialTransaction::STATUS_POSTED,
        'reference' => 'REARN-CYCLE-1',
        'idempotency_key' => 'test:rearn:1',
        'posted_at' => $postedAt,
        'created_at' => $postedAt,
    ]);
    FinancialTransaction::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'transaction_type' => FinancialTransaction::TYPE_ADJUSTMENT,
        'amount' => -5000,
        'currency' => 'MMK',
        'status' => FinancialTransaction::STATUS_POSTED,
        'reference' => 'RADJ-CYCLE-1',
        'idempotency_key' => 'test:radj:1',
        'posted_at' => $postedAt,
        'created_at' => $postedAt,
    ]);

    // Raise weekly restaurant threshold above 25,000 -> below-threshold balance is held (not generated, not lost)
    $weeklyRestSetting = SettlementSetting::where('recipient_type', 'restaurant')->where('frequency', 'weekly')->firstOrFail();
    $weeklyRestSetting->update(['minimum_amount' => 50000]);

    $cycleService = app(SettlementCycleService::class);
    $window = [
        'cycle_key' => '2026-W50',
        'start' => $postedAt->startOfWeek(),
        'end' => $postedAt->endOfWeek(),
    ];

    $held = $cycleService->generateForRestaurant($ctx['restaurant'], 'weekly', $window, $weeklyRestSetting);
    expect($held)->toBeNull();

    // Lower threshold to 20,000 -> carried-forward balance generates cleanly
    $weeklyRestSetting->update(['minimum_amount' => 20000]);
    $generated = $cycleService->generateForRestaurant($ctx['restaurant'], 'weekly', $window, $weeklyRestSetting);

    expect($generated)->not->toBeNull()
        ->and((float) $generated->gross_amount)->toBe(30000.0)
        ->and((float) $generated->deductions_amount)->toBe(5000.0)
        ->and((float) $generated->net_payable)->toBe(25000.0)
        ->and($generated->status)->toBe(Settlement::STATUS_PENDING_APPROVAL);

    // Duplicate cycle is prevented
    $duplicate = $cycleService->generateForRestaurant($ctx['restaurant'], 'weekly', $window, $weeklyRestSetting);
    expect($duplicate)->toBeNull();

    // Biker with unremitted COD is blocked from settlement generation
    FinancialTransaction::create([
        'user_id' => $ctx['bikerUser']->id,
        'rider_id' => $ctx['bikerUser']->id,
        'transaction_type' => FinancialTransaction::TYPE_RIDER_EARNING,
        'amount' => 15000,
        'currency' => 'MMK',
        'status' => FinancialTransaction::STATUS_POSTED,
        'reference' => 'BEARN-CYCLE-1',
        'idempotency_key' => 'test:bearn:1',
        'posted_at' => $postedAt,
        'created_at' => $postedAt,
    ]);
    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'name' => 'Cycle Branch',
        'slug' => 'cycle-branch',
        'phone' => '09500777112',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);
    $codOrder = Order::create([
        'order_number' => 'ORD-COD-CYCLE-1',
        'customer_id' => $ctx['customer']->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 7000,
        'delivery_fee' => 1000,
        'total_amount' => 8000,
        'commission_rate' => 10,
        'commission_amount' => 700,
        'payment_method' => 'cash_on_delivery',
        'payment_status' => 'pending',
        'order_status' => 'delivered',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);

    CodRemittance::create([
        'delivery_partner_id' => $ctx['biker']->id,
        'rider_id' => $ctx['bikerUser']->id,
        'order_id' => $codOrder->id,
        'amount_collected' => 8000,
        'amount_remitted' => 0,
        'status' => CodRemittance::STATUS_PENDING,
        'collected_at' => $postedAt,
    ]);

    $weeklyBikerSetting = SettlementSetting::where('recipient_type', 'delivery_partner')->where('frequency', 'weekly')->firstOrFail();
    $blockedBikerStl = $cycleService->generateForBiker($ctx['biker'], 'weekly', $window, $weeklyBikerSetting);
    expect($blockedBikerStl)->toBeNull();

    // Scheduled Artisan command runs cleanly
    expect(Artisan::call('settlements:generate', ['--frequency' => 'all']))->toBe(0);
});

test('payout execution separates approval from paid, requires evidence, handles failure retries, and reconciles ledger', function () {
    Storage::fake('local');
    $ctx = seedSettlementLifecycleContext();

    $postedAt = CarbonImmutable::now()->subDay();
    $tx = FinancialTransaction::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'transaction_type' => FinancialTransaction::TYPE_RESTAURANT_EARNING,
        'amount' => 40000,
        'currency' => 'MMK',
        'status' => FinancialTransaction::STATUS_POSTED,
        'reference' => 'REARN-EXEC-1',
        'idempotency_key' => 'test:exec:1',
        'posted_at' => $postedAt,
        'created_at' => $postedAt,
    ]);

    $setting = SettlementSetting::where('recipient_type', 'restaurant')->where('frequency', 'weekly')->firstOrFail();
    $settlement = app(SettlementCycleService::class)->generateForRestaurant($ctx['restaurant'], 'weekly', [
        'cycle_key' => '2026-W51',
        'start' => $postedAt->startOfWeek(),
        'end' => $postedAt->endOfWeek(),
    ], $setting);

    // Approve settlement (does NOT mark paid or post payout ledger)
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settlements.approve', $settlement))
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect(FinancialTransaction::where('transaction_type', FinancialTransaction::TYPE_SETTLEMENT_PAYOUT)->count())->toBe(0);

    // Start processing
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settlements.start-processing', $settlement), [
            'payout_account_id' => $ctx['restAccount']->id,
        ])
        ->assertOk();

    // Mark failed preserves balance & allows retry
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settlements.mark-failed', $settlement), [
            'reason' => 'Wallet network timeout',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'failed');

    // Retry processing & confirm paid requires external_transaction_reference
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settlements.start-processing', $settlement), [
            'payout_account_id' => $ctx['restAccount']->id,
        ])
        ->assertOk();

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settlements.confirm-paid', $settlement), [
            'payout_account_id' => $ctx['restAccount']->id,
        ])
        ->assertStatus(422);

    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settlements.confirm-paid', $settlement), [
            'payout_account_id' => $ctx['restAccount']->id,
            'external_transaction_reference' => 'KBZ-STL-889900',
            'transfer_receipt' => UploadedFile::fake()->image('payout-slip.png'),
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.external_transaction_reference', 'KBZ-STL-889900');

    expect(PayoutExecution::where('settlement_id', $settlement->id)->where('status', 'paid')->count())->toBe(1)
        ->and(FinancialTransaction::where('transaction_type', FinancialTransaction::TYPE_SETTLEMENT_PAYOUT)->count())->toBe(1);

    // Duplicate confirmPaid is rejected
    $this->actingAs($ctx['admin'])
        ->postJson(route('admin.settlements.confirm-paid', $settlement), [
            'payout_account_id' => $ctx['restAccount']->id,
            'external_transaction_reference' => 'KBZ-STL-889901',
        ])
        ->assertStatus(422);

    // Reconciliation audit confirms balanced state
    $recon = app(SettlementReconciliationService::class)->audit();
    expect($recon['is_balanced'])->toBeTrue()
        ->and($recon['paid_without_external_reference'])->toBe([]);

    // Customer & unauthorized users cannot access settlement admin endpoints
    $this->actingAs($ctx['customer'])
        ->getJson(route('admin.settlement-settings.index'))
        ->assertForbidden();
    $this->actingAs($ctx['owner'])
        ->postJson(route('admin.settlements.approve', $settlement))
        ->assertForbidden();
});
