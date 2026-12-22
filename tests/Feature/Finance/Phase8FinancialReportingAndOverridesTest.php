<?php

use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use App\Models\Role;
use App\Models\User;
use App\Services\Finance\FinancialLedgerService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('returns balanced platform financial summary, ledger listing, and manages restaurant commission overrides', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Report Kitchen',
        'slug' => 'report-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $ledger = app(FinancialLedgerService::class);
    $ledger->record([
        'restaurant_profile_id' => $restaurant->id,
        'transaction_type' => FinancialTransaction::TYPE_COMMISSION,
        'amount' => 4500,
        'idempotency_key' => 'rep:comm:1',
    ], [
        ['account_code' => '2000', 'account_name' => 'Order Clearing Liability', 'debit' => 4500],
        ['account_code' => '4010', 'account_name' => 'Commission Revenue', 'credit' => 4500],
    ]);

    $ledger->record([
        'restaurant_profile_id' => $restaurant->id,
        'transaction_type' => FinancialTransaction::TYPE_SUBSCRIPTION_FEE,
        'amount' => 30000,
        'idempotency_key' => 'rep:sub:1',
    ], [
        ['account_code' => '1000', 'account_name' => 'Platform Cash / Bank', 'debit' => 30000],
        ['account_code' => '4030', 'account_name' => 'Subscription Revenue', 'credit' => 30000],
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.finance.summary'))
        ->assertOk()
        ->assertJsonPath('data.commission_revenue', 4500)
        ->assertJsonPath('data.subscription_revenue', 30000)
        ->assertJsonPath('data.net_platform_revenue', 34500)
        ->assertJsonPath('trial_balance.total_debits', 34500)
        ->assertJsonPath('trial_balance.total_credits', 34500)
        ->assertJsonPath('trial_balance.is_balanced', true);

    $this->actingAs($admin)
        ->getJson(route('admin.finance.ledger'))
        ->assertOk()
        ->assertJsonCount(2, 'data.data');

    $this->actingAs($admin)
        ->patchJson(route('admin.restaurants.commission-override', $restaurant), [
            'commission_rate_override' => 7.50,
        ])
        ->assertOk()
        ->assertJsonPath('data.commission_rate_override', '7.50')
        ->assertJsonPath('data.commission_override_approved_by', $admin->id);
});
