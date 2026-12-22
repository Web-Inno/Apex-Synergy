<?php

use App\Models\FinancialTransaction;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class]);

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
});

it('creates subscription invoice on subscribe and posts subscription revenue ledger entry when activated', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Billing Kitchen',
        'slug' => 'billing-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $standardPlan = SubscriptionPlan::where('slug', 'standard')->firstOrFail();

    $subRes = $this->actingAs($owner)
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $standardPlan->id,
            'payment_method' => 'kbzpay',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('invoice.status', SubscriptionInvoice::STATUS_PENDING)
        ->assertJsonPath('invoice.amount', '30000.00');

    $subscriptionId = $subRes->json('data.id');
    $invoiceId = $subRes->json('invoice.id');

    $subscription = RestaurantSubscription::findOrFail($subscriptionId);
    expect((float) $subscription->commission_rate_snapshot)->toBe(12.0);

    // A reference is not payment verification: paid plans remain inactive until the
    // invoice is verified through the dedicated workflow.
    $this->actingAs($admin)
        ->patchJson(route('admin.subscriptions.status', $subscription), [
            'status' => 'active',
            'payment_method' => 'kbzpay',
            'payment_reference' => 'KBZ-SUB-001',
        ])
        ->assertStatus(422);

    $this->actingAs($admin)
        ->patchJson(route('admin.subscription-invoices.pay', $invoiceId), [
            'payment_method' => 'kbzpay',
            'payment_reference' => 'KBZ-SUB-001',
        ])
        ->assertOk();

    $invoice = SubscriptionInvoice::findOrFail($invoiceId);
    expect($invoice->status)->toBe(SubscriptionInvoice::STATUS_PAID)
        ->and($invoice->paid_at)->not->toBeNull();
    expect($subscription->refresh()->status)->toBe('active');

    $tx = FinancialTransaction::where('idempotency_key', 'sub_invoice:'.$invoice->id.':paid')->first();
    expect($tx)->not->toBeNull()
        ->and($tx->transaction_type)->toBe(FinancialTransaction::TYPE_SUBSCRIPTION_FEE)
        ->and((float) $tx->amount)->toBe(30000.0)
        ->and((float) $tx->journalEntry->lines->sum('debit'))->toBe(30000.0)
        ->and((float) $tx->journalEntry->lines->sum('credit'))->toBe(30000.0);

    // Restaurant can view its subscription invoices
    $this->actingAs($owner)
        ->getJson(route('restaurant.subscription-invoices.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Admin can configure subscription plans
    $this->actingAs($admin)
        ->patchJson(route('admin.subscription-plans.update', $standardPlan), [
            'price' => 35000,
            'commission_rate' => 11.50,
        ])
        ->assertOk()
        ->assertJsonPath('data.price', '35000.00')
        ->assertJsonPath('data.commission_rate', '11.50');
});
