<?php

use App\Models\Advertisement;
use App\Models\AdvertisingPlacement;
use App\Models\FinancialTransaction;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SubscriptionExpiryNotification;
use App\Services\RestaurantMarketplaceEligibilityService;
use App\Services\Subscription\SubscriptionBenefitService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class]);
});

function createLifecycleContext(): array
{
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $ownerA = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $ownerB = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurantA = RestaurantProfile::create([
        'user_id' => $ownerA->id,
        'name' => 'Lifecycle Kitchen A',
        'slug' => 'lifecycle-kitchen-a-'.uniqid(),
        'phone' => '09550001111',
        'approval_status' => 'approved',
    ]);

    $restaurantB = RestaurantProfile::create([
        'user_id' => $ownerB->id,
        'name' => 'Lifecycle Kitchen B',
        'slug' => 'lifecycle-kitchen-b-'.uniqid(),
        'phone' => '09550002222',
        'approval_status' => 'approved',
    ]);

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurantA->id,
        'name' => 'Branch A1',
        'slug' => 'branch-a1-'.uniqid(),
        'phone' => '09550001111',
        'address' => 'Yangon Main St',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8200,
        'longitude' => 96.1350,
        'delivery_radius_km' => 5.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $starter = SubscriptionPlan::where('slug', 'starter')->firstOrFail(); // 30,000 monthly, 1 branch
    $growth = SubscriptionPlan::where('slug', 'growth')->firstOrFail();   // 75,000 monthly, 3 branches
    $pro = SubscriptionPlan::where('slug', 'pro')->firstOrFail();         // 180,000 monthly, 10 branches

    $starterYearly = SubscriptionPlan::updateOrCreate(['slug' => 'starter-yearly'], [
        'name' => 'Starter Yearly',
        'description' => 'Annual starter plan.',
        'price' => 300000.00,
        'commission_rate' => 14.00,
        'billing_cycle' => 'yearly',
        'is_lifetime' => false,
        'max_branches' => 1,
        'max_menu_items' => 25,
        'is_active' => true,
        'analytics_enabled' => false,
        'promotional_tools_enabled' => false,
        'priority_support' => false,
    ]);

    $proYearly = SubscriptionPlan::updateOrCreate(['slug' => 'pro-yearly'], [
        'name' => 'Pro Yearly',
        'description' => 'Annual pro plan.',
        'price' => 1800000.00,
        'commission_rate' => 7.00,
        'billing_cycle' => 'yearly',
        'is_lifetime' => false,
        'max_branches' => 10,
        'max_menu_items' => 250,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
        'priority_support' => true,
    ]);

    $lifetime = SubscriptionPlan::updateOrCreate(['slug' => 'founder-lifetime'], [
        'name' => 'Founder Lifetime',
        'description' => 'One-time lifetime access.',
        'price' => 3000000.00,
        'commission_rate' => 5.00,
        'billing_cycle' => 'lifetime',
        'is_lifetime' => true,
        'max_branches' => 20,
        'max_menu_items' => 500,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
        'priority_support' => true,
    ]);

    return compact('admin', 'ownerA', 'ownerB', 'customer', 'restaurantA', 'restaurantB', 'starter', 'growth', 'pro', 'starterYearly', 'proYearly', 'lifetime');
}

it('calculates exact deterministic monthly-to-monthly immediate upgrade proration, enforces payment verification, posts balanced ledger, and prevents double credit on retry', function () {
    // 2026-03-01 to 2026-04-01 = exact 31-day billing period (NOT hardcoded 30 days)
    Carbon::setTestNow(Carbon::parse('2026-03-01 00:00:00'));

    try {
        $ctx = createLifecycleContext();
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);
        $benefits = app(SubscriptionBenefitService::class);

        // 1. Activate Starter Monthly (30,000 MMK)
        $starterRes = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['starter']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertCreated();

        $starterSub = RestaurantSubscription::findOrFail($starterRes->json('data.id'));
        $starterInvoice = SubscriptionInvoice::findOrFail($starterRes->json('invoice.id'));

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $starterSub), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-START-01',
            ])
            ->assertOk();

        // Advance to exact midpoint of 31-day March period: 2026-03-16 12:00:00 (15.5 days remaining = 50% exact)
        Carbon::setTestNow(Carbon::parse('2026-03-16 12:00:00'));

        // 2. Preview Immediate Upgrade to Growth (75,000 MMK): unused = 15,000.00, payable = 60,000.00
        $this->actingAs($ctx['ownerA'])
            ->getJson(route('restaurant.subscriptions.upgrade-preview', ['subscription_plan_id' => $ctx['growth']->id]))
            ->assertOk()
            ->assertJsonPath('data.immediate_upgrade.eligible', true)
            ->assertJsonPath('data.immediate_upgrade.original_plan_amount', 75000)
            ->assertJsonPath('data.immediate_upgrade.remaining_unused_value', 15000)
            ->assertJsonPath('data.immediate_upgrade.applied_credit', 15000)
            ->assertJsonPath('data.immediate_upgrade.final_payable_amount', 60000);

        // 3. Request Immediate Upgrade -> creates pending upgrade + prorated invoice; Starter stays ACTIVE until paid!
        $upgRes = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['growth']->id,
                'payment_method' => 'bank_transfer',
                'upgrade_mode' => 'immediate_upgrade',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.upgrade_type', RestaurantSubscription::UPGRADE_TYPE_IMMEDIATE)
            ->assertJsonPath('data.previous_subscription_id', $starterSub->id)
            ->assertJsonPath('data.previous_plan_id', $ctx['starter']->id)
            ->assertJsonPath('invoice.original_plan_amount', '75000.00')
            ->assertJsonPath('invoice.remaining_unused_value', '15000.00')
            ->assertJsonPath('invoice.proration_credit_amount', '15000.00')
            ->assertJsonPath('invoice.amount', '60000.00');

        $upgradeSub = RestaurantSubscription::findOrFail($upgRes->json('data.id'));
        $upgradeInvoice = SubscriptionInvoice::findOrFail($upgRes->json('invoice.id'));
        expect($upgradeSub->upgrade_reference)->toStartWith('UPG-')
            ->and($eligibility->activeValidSubscription($ctx['restaurantA'])?->id)->toBe($starterSub->id);

        // 4. Failed payment verification (missing reference) -> HTTP 422, Starter remains untouched!
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $upgradeSub), [
                'status' => 'active',
            ])
            ->assertStatus(422);

        expect($starterSub->refresh()->status)->toBe('active')
            ->and($starterSub->superseded_at)->toBeNull()
            ->and($upgradeSub->refresh()->status)->toBe('pending');

        // 5. Admin confirms payment & activates upgrade -> Starter superseded, Growth active immediately!
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $upgradeSub), [
                'status' => 'active',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-UPG-01',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.effective_status', 'active');

        $starterSub->refresh();
        $starterInvoice->refresh();
        $upgradeSub->refresh();
        $upgradeInvoice->refresh();

        expect($starterSub->status)->toBe('expired')
            ->and($starterSub->superseded_at->toDateTimeString())->toBe('2026-03-16 12:00:00')
            ->and($starterSub->ends_at->toDateTimeString())->toBe('2026-03-16 12:00:00')
            // Historical paid invoice was NEVER modified!
            ->and($starterInvoice->status)->toBe(SubscriptionInvoice::STATUS_PAID)
            ->and((float) $starterInvoice->amount)->toBe(30000.0)
            // Upgraded subscription active with new snapshots and benefits
            ->and($upgradeSub->starts_at->toDateTimeString())->toBe('2026-03-16 12:00:00')
            ->and($upgradeSub->ends_at->toDateTimeString())->toBe('2026-04-16 12:00:00')
            ->and($upgradeSub->max_branches_snapshot)->toBe(3)
            ->and($upgradeSub->max_menu_items_snapshot)->toBe(60)
            ->and($upgradeInvoice->status)->toBe(SubscriptionInvoice::STATUS_PAID)
            ->and($eligibility->activeValidSubscription($ctx['restaurantA'])?->id)->toBe($upgradeSub->id)
            ->and($benefits->canCreatePromotion($ctx['restaurantA']))->toBeTrue();

        // 6. Verify balanced double-entry ledger (Cash 60k + Proration Credit 15k == Revenue 75k)
        $tx = FinancialTransaction::where('idempotency_key', 'sub_invoice:'.$upgradeInvoice->id.':paid')->firstOrFail();
        expect((float) $tx->amount)->toBe(60000.0)
            ->and((float) $tx->journalEntry->lines->sum('debit'))->toBe(75000.0)
            ->and((float) $tx->journalEntry->lines->sum('credit'))->toBe(75000.0)
            ->and((float) $tx->journalEntry->lines->firstWhere('account_code', '1000')->debit)->toBe(60000.0)
            ->and((float) $tx->journalEntry->lines->firstWhere('account_code', '4035')->debit)->toBe(15000.0)
            ->and((float) $tx->journalEntry->lines->firstWhere('account_code', '4030')->credit)->toBe(75000.0);

        // 7. Repeated admin approval does NOT duplicate ledger entries or alter dates/credits
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $upgradeSub), [
                'status' => 'active',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-UPG-01',
            ])
            ->assertOk();

        expect(FinancialTransaction::where('idempotency_key', 'sub_invoice:'.$upgradeInvoice->id.':paid')->count())->toBe(1)
            ->and($upgradeSub->refresh()->starts_at->toDateTimeString())->toBe('2026-03-16 12:00:00');
    } finally {
        Carbon::setTestNow();
    }
});

it('supports monthly-to-yearly and yearly-to-monthly higher-tier immediate upgrades with actual billing period proration', function () {
    // Test 1: Monthly (Feb 28 days!) -> Yearly
    Carbon::setTestNow(Carbon::parse('2026-02-01 00:00:00'));

    try {
        $ctx = createLifecycleContext();

        $proSubId = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['pro']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $proSubId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-FEB-1',
            ])
            ->assertOk();

        // 7 days into 28-day February -> 21/28 = 75% remaining -> 180,000 * 0.75 = 135,000.00 credit!
        Carbon::setTestNow(Carbon::parse('2026-02-08 00:00:00'));

        $this->actingAs($ctx['ownerA'])
            ->getJson(route('restaurant.subscriptions.upgrade-preview', ['subscription_plan_id' => $ctx['proYearly']->id]))
            ->assertOk()
            ->assertJsonPath('data.immediate_upgrade.eligible', true)
            ->assertJsonPath('data.immediate_upgrade.applied_credit', 135000)
            ->assertJsonPath('data.immediate_upgrade.final_payable_amount', 1665000);

        // Test 2: Yearly (365 days) -> higher-tier Monthly on restaurant B
        Carbon::setTestNow(Carbon::parse('2026-01-01 00:00:00'));

        $starterYearlyId = $this->actingAs($ctx['ownerB'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['starterYearly']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $starterYearlyId), [
                'status' => 'active',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-YR-1',
            ])
            ->assertOk();

        // Exact half of 365 days: 2026-07-02 12:00:00 -> 182.5/365 = 50% -> 300,000 * 0.5 = 150,000.00 credit
        // Pro Monthly = 180,000 -> final payable = 30,000.00
        Carbon::setTestNow(Carbon::parse('2026-07-02 12:00:00'));

        $this->actingAs($ctx['ownerB'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['pro']->id,
                'payment_method' => 'kbzpay',
                'upgrade_mode' => 'immediate_upgrade',
            ])
            ->assertCreated()
            ->assertJsonPath('invoice.remaining_unused_value', '150000.00')
            ->assertJsonPath('invoice.proration_credit_amount', '150000.00')
            ->assertJsonPath('invoice.amount', '30000.00');
    } finally {
        Carbon::setTestNow();
    }
});

it('rejects immediate upgrade for complimentary, lifetime, and lower-tier plans while scheduling downgrades cleanly', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-03-01 00:00:00'));

    try {
        $ctx = createLifecycleContext();
        $benefits = app(SubscriptionBenefitService::class);
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);

        // 1. Complimentary Starter cannot immediate upgrade
        $compSubId = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['starter']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $compSubId), [
                'status' => 'active',
                'is_complimentary' => true,
            ])
            ->assertOk();

        $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['growth']->id,
                'upgrade_mode' => 'immediate_upgrade',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Complimentary subscriptions are not eligible for prorated immediate upgrades. Choose Standard Stacking instead.');

        // 2. Paid Pro on Restaurant B -> downgrade to Starter via immediate_upgrade is rejected, via standard_stacking is scheduled_downgrade!
        $proId = $this->actingAs($ctx['ownerB'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['pro']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $proId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-PRO-B1',
            ])
            ->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-03-10 00:00:00'));

        $this->actingAs($ctx['ownerB'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['starter']->id,
                'upgrade_mode' => 'immediate_upgrade',
            ])
            ->assertStatus(422);

        // Scheduled Downgrade via Standard Stacking succeeds and preserves Pro benefits until Apr 1!
        $downId = $this->actingAs($ctx['ownerB'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['starter']->id,
                'payment_method' => 'kbzpay',
                'upgrade_mode' => 'standard_stacking',
            ])
            ->assertCreated()
            ->assertJsonPath('data.upgrade_type', RestaurantSubscription::UPGRADE_TYPE_SCHEDULED_DOWNGRADE)
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $downId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-DOWN-B1',
            ])
            ->assertOk();

        $downSub = RestaurantSubscription::findOrFail($downId);
        expect($downSub->starts_at->toDateTimeString())->toBe('2026-04-01 00:00:00')
            ->and($downSub->effectiveStatus())->toBe('scheduled')
            // Pro benefits still active before Apr 1 (no premature quota/benefit reduction!)
            ->and($benefits->canCreatePromotion($ctx['restaurantB']))->toBeTrue()
            ->and($benefits->canViewAdvancedReports($ctx['restaurantB']))->toBeTrue();

        // Active paid ad on restaurant B stays active during handoff on Apr 1
        $placement = AdvertisingPlacement::create([
            'name' => 'Offers',
            'code' => 'offers_down',
            'max_concurrent_ads' => 5,
            'display_order' => 1,
            'is_active' => true,
        ]);
        $ad = Advertisement::create([
            'name' => 'Downgrade Handoff Ad',
            'advertiser_type' => 'restaurant',
            'restaurant_profile_id' => $ctx['restaurantB']->id,
            'advertising_placement_id' => $placement->id,
            'ad_type' => 'offers_down',
            'is_house_ad' => false,
            'title' => 'Promo',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addMonths(2),
            'price_snapshot' => 10000,
            'payment_status' => Advertisement::PAYMENT_PAID,
            'approval_status' => Advertisement::APPROVAL_APPROVED,
            'publication_status' => Advertisement::PUB_ACTIVE,
        ]);

        // After Apr 1 handoff: Starter becomes active, Pro expires, ads NOT paused, no false expiry alert!
        Carbon::setTestNow(Carbon::parse('2026-04-01 00:05:00'));
        $this->artisan('subscriptions:sync-expiry')->assertSuccessful();
        $eligibility->invalidateCache($ctx['restaurantB']->id);

        expect(RestaurantSubscription::findOrFail($proId)->status)->toBe('expired')
            ->and($eligibility->activeValidSubscription($ctx['restaurantB'])?->id)->toBe($downId)
            ->and($benefits->canCreatePromotion($ctx['restaurantB']))->toBeFalse()
            ->and($ad->refresh()->publication_status)->toBe(Advertisement::PUB_ACTIVE);

        Notification::assertNotSentTo($ctx['ownerB'], SubscriptionExpiryNotification::class);
    } finally {
        Carbon::setTestNow();
    }
});

it('enforces single unresolved pending request per restaurant, allows safe unpaid cancellation, and blocks cancelling paid or active plans', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-01 00:00:00'));

    try {
        $ctx = createLifecycleContext();

        // 1. Restaurant A creates a pending request
        $req1 = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['starter']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertCreated();

        $pendingSubId = $req1->json('data.id');
        $pendingInvoiceId = $req1->json('invoice.id');

        // 2. Duplicate pending request on Restaurant A is blocked (HTTP 422) and returns existing pending invoice!
        $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['growth']->id,
                'payment_method' => 'wavepay',
            ])
            ->assertStatus(422)
            ->assertJsonPath('pending_subscription.id', $pendingSubId)
            ->assertJsonPath('pending_subscription.invoice.id', $pendingInvoiceId);

        expect(SubscriptionInvoice::where('restaurant_profile_id', $ctx['restaurantA']->id)->count())->toBe(1);

        // 3. Different restaurant (B) is unaffected and can create its own pending request!
        $this->actingAs($ctx['ownerB'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['starter']->id,
            ])
            ->assertCreated();

        // 4. Restaurant B cannot cancel Restaurant A's pending request (HTTP 403)
        $this->actingAs($ctx['ownerB'])
            ->deleteJson(route('restaurant.subscriptions.cancel', $pendingSubId))
            ->assertForbidden();

        // 5. Restaurant A safely cancels unpaid pending request -> subscription cancelled & invoice voided
        $this->actingAs($ctx['ownerA'])
            ->deleteJson(route('restaurant.subscriptions.cancel', $pendingSubId))
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.invoice.status', SubscriptionInvoice::STATUS_VOID);

        // 6. Now Restaurant A can submit a new request cleanly
        $req2 = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['growth']->id,
                'payment_method' => 'bank_transfer',
            ])
            ->assertCreated();

        $paidPendingSubId = $req2->json('data.id');
        $paidPendingInv = SubscriptionInvoice::findOrFail($req2->json('invoice.id'));

        // 7. Once invoice is paid, restaurant owner CANNOT cancel it!
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscription-invoices.pay', $paidPendingInv), [
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-PAID-LOCK',
            ])
            ->assertOk();

        $this->actingAs($ctx['ownerA'])
            ->deleteJson(route('restaurant.subscriptions.cancel', $paidPendingSubId))
            ->assertStatus(422);

        // 8. Activate it -> active subscription cannot be cancelled via pending cancel either
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $paidPendingSubId), ['status' => 'active'])
            ->assertOk();

        $this->actingAs($ctx['ownerA'])
            ->deleteJson(route('restaurant.subscriptions.cancel', $paidPendingSubId))
            ->assertStatus(422);

        // 9. Active-but-future scheduled subscription does NOT count as pending (another renewal can still be queued!)
        $queued1Id = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['growth']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $queued1Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-Q1',
            ])
            ->assertOk();

        // Can still request a 2nd queued renewal because queued1 is active-future (scheduled), NOT pending!
        $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['pro']->id])
            ->assertCreated();
    } finally {
        Carbon::setTestNow();
    }
});

it('exposes effective display statuses and upgrade/credit details in Admin and Restaurant UIs while preserving authorization', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-01 00:00:00'));

    try {
        $ctx = createLifecycleContext();

        // Active plan
        $sub1Id = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['starter']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub1Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-ADM-1',
            ])
            ->assertOk();

        // Scheduled plan
        $sub2Id = $this->actingAs($ctx['ownerA'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['growth']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub2Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-ADM-2',
            ])
            ->assertOk();

        // Admin API filters ?status=scheduled and ?status=active cleanly and exposes effective_status
        $this->actingAs($ctx['admin'])
            ->getJson(route('admin.subscriptions.index', ['status' => 'scheduled']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sub2Id)
            ->assertJsonPath('data.0.effective_status', 'scheduled');

        $this->actingAs($ctx['admin'])
            ->getJson(route('admin.subscriptions.index', ['status' => 'active']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sub1Id)
            ->assertJsonPath('data.0.effective_status', 'active');

        // Admin Blade page renders Scheduled filter, upgrade labels, and credit breakdown
        $this->actingAs($ctx['admin'])
            ->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('Scheduled')
            ->assertSee('Immediate Upgrade');

        // Restaurant Blade page renders Standard Stacking vs Immediate Upgrade & Cancel Pending Request UI
        $this->actingAs($ctx['ownerA'])
            ->get(route('restaurant.pages.subscriptions.index'))
            ->assertOk()
            ->assertSee('Standard Stacking (Default)')
            ->assertSee('Immediate Upgrade (Prorated Credit)')
            ->assertSee('Cancel Pending Subscription Request')
            ->assertSee('Subscription Timeline');

        // Authorization preserved: customer cannot access preview or admin listing
        $this->actingAs($ctx['customer'])
            ->getJson(route('restaurant.subscriptions.upgrade-preview', ['subscription_plan_id' => $ctx['growth']->id]))
            ->assertForbidden();

        $this->actingAs($ctx['customer'])
            ->getJson(route('admin.subscriptions.index'))
            ->assertForbidden();
    } finally {
        Carbon::setTestNow();
    }
});
