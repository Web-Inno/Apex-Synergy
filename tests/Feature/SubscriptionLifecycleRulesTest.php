<?php

use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Finance\SubscriptionBillingService;
use App\Services\RestaurantMarketplaceEligibilityService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $this->owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $this->restaurant = RestaurantProfile::create([
        'user_id' => $this->owner->id, 'name' => 'Lifecycle Kitchen', 'slug' => 'lifecycle-kitchen',
        'phone' => '09123456789', 'approval_status' => 'approved',
    ]);
    $this->monthly = subscriptionLifecyclePlan('Monthly', 'monthly', false, 30000);
});

afterEach(fn () => Carbon::setTestNow());

test('new activations enforce today only and schedule 10am without trusting end timestamps', function () {
    Carbon::setTestNow(Carbon::parse('2026-01-31 09:30:00', 'UTC'));
    $sub = lifecycleSubscription($this->restaurant, $this->monthly, true);

    $this->actingAs($this->admin)->patchJson(route('admin.subscriptions.status', $sub), [
        'status' => 'active', 'starts_at' => '2026-01-30',
    ])->assertStatus(422)->assertJsonValidationErrors('starts_at');

    $this->actingAs($this->admin)->patchJson(route('admin.subscriptions.status', $sub), [
        'status' => 'active', 'starts_at' => '2026-02-01',
    ])->assertStatus(422)->assertJsonValidationErrors('starts_at');

    $this->actingAs($this->admin)->patchJson(route('admin.subscriptions.status', $sub), [
        'status' => 'active', 'starts_at' => '2026-01-31', 'ends_at' => '2099-01-01',
    ])->assertStatus(422)->assertJsonValidationErrors('ends_at');

    $this->actingAs($this->admin)->patchJson(route('admin.subscriptions.status', $sub), [
        'status' => 'active',
    ])->assertOk();

    expect($sub->refresh()->starts_at->format('Y-m-d H:i:s'))->toBe('2026-01-31 10:00:00')
        ->and($sub->ends_at->format('Y-m-d H:i:s'))->toBe('2026-02-28 10:00:00');

    Carbon::setTestNow(Carbon::parse('2026-03-01 10:00:01', 'UTC'));
    $next = lifecycleSubscription($this->restaurant, $this->monthly, true);
    $this->actingAs($this->admin)->patchJson(route('admin.subscriptions.status', $next), [
        'status' => 'active',
    ])->assertOk();
    expect($next->refresh()->starts_at->format('Y-m-d H:i:s'))->toBe('2026-03-02 10:00:00');
});

test('duration calculation preserves 10am for yearly leap dates and lifetime plans', function () {
    $billing = app(SubscriptionBillingService::class);
    $yearly = subscriptionLifecyclePlan('Yearly', 'yearly', false, 1);
    $lifetime = subscriptionLifecyclePlan('Lifetime', 'lifetime', true, 1);
    $start = Carbon::parse('2024-02-29 10:00:00', 'UTC');

    expect($billing->endsAt($yearly, $start)->format('Y-m-d H:i:s'))->toBe('2025-02-28 10:00:00')
        ->and($billing->endsAt($lifetime, $start))->toBeNull();
});

test('payment verification queues one same-plan renewal at the existing exclusive end and blocks duplicates', function () {
    Carbon::setTestNow(Carbon::parse('2026-04-01 09:00:00', 'UTC'));
    $current = lifecycleSubscription($this->restaurant, $this->monthly, true, 'active');
    $current->forceFill(['starts_at' => now()->subDay(), 'ends_at' => Carbon::parse('2026-04-30 10:00:00', 'UTC')])->save();
    $renewal = lifecycleSubscription($this->restaurant, $this->monthly, false);
    $invoice = $renewal->invoice;

    $this->actingAs($this->admin)->patchJson(route('admin.subscription-invoices.pay', $invoice), [
        'payment_method' => 'manual', 'payment_reference' => 'RENEW-001',
    ])->assertStatus(422);

    $attempt = \App\Models\MmpayCollectionAttempt::create([
        'payable_type' => \App\Models\MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE,
        'payable_id' => $invoice->id,
        'gateway_order_id' => 'COL-SUB-LIFECYCLE-1',
        'amount_mmk' => (int) $invoice->amount,
        'currency' => 'MMK',
        'status' => \App\Models\MmpayCollectionAttempt::STATUS_PENDING,
        'initiated_by' => $this->owner->id,
        'provider_status' => 'PENDING',
        'expires_at' => now()->addMinutes(15),
    ]);
    app(\App\Services\MmpayCollectionService::class)->handleGatewayOutcome($attempt->gateway_order_id, 'SUCCESS', [
        'orderId' => $attempt->gateway_order_id,
        'amount' => (int) $invoice->amount,
        'currency' => 'MMK',
        'status' => 'SUCCESS',
        'vendorQrRefId' => 'RENEW-MMQR-001',
    ]);

    expect($renewal->refresh()->status)->toBe('active')
        ->and($renewal->starts_at->format('Y-m-d H:i:s'))->toBe('2026-04-30 10:00:00')
        ->and($renewal->ends_at->format('Y-m-d H:i:s'))->toBe('2026-05-30 10:00:00');

    $pending = RestaurantSubscription::create([
        'restaurant_profile_id' => $this->restaurant->id, 'subscription_plan_id' => $this->monthly->id,
        'max_branches_snapshot' => 1, 'status' => 'pending',
    ]);
    expect($pending)->not->toBeNull();
    $this->actingAs($this->owner)->postJson(route('restaurant.subscriptions.store'), [
        'subscription_plan_id' => $this->monthly->id,
    ])->assertStatus(422)->assertJsonValidationErrors('subscription_plan_id');

    $eligibility = app(RestaurantMarketplaceEligibilityService::class);
    expect($current->refresh()->isActive())->toBeTrue()
        ->and($renewal->refresh()->isActive())->toBeFalse()
        ->and($eligibility->activeValidSubscription($this->restaurant)->id)->toBe($current->id);
});

function subscriptionLifecyclePlan(string $name, string $cycle, bool $lifetime, float $price): SubscriptionPlan
{
    return SubscriptionPlan::create([
        'name' => $name, 'slug' => str($name)->slug()->append('-lifecycle')->toString(), 'price' => $price,
        'billing_cycle' => $cycle, 'is_lifetime' => $lifetime, 'max_branches' => 1, 'max_menu_items' => 10,
        'commission_rate' => 10, 'is_active' => true,
    ]);
}

function lifecycleSubscription(RestaurantProfile $restaurant, SubscriptionPlan $plan, bool $complimentary, string $status = 'pending'): RestaurantSubscription
{
    $sub = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id, 'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 1, 'max_menu_items_snapshot' => 10, 'commission_rate_snapshot' => 10,
        'status' => $status, 'is_complimentary' => $complimentary,
    ]);
    if (! $complimentary) {
        SubscriptionInvoice::create([
            'invoice_number' => 'INV-LIFE-'.$sub->id, 'restaurant_profile_id' => $restaurant->id,
            'restaurant_subscription_id' => $sub->id, 'subscription_plan_id' => $plan->id, 'amount' => $plan->price,
            'billing_cycle' => $plan->billing_cycle, 'status' => 'pending', 'issued_at' => now(),
        ]);
    }
    return $sub->load('invoice');
}
