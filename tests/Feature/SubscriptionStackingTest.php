<?php

use App\Models\Advertisement;
use App\Models\AdvertisingPlacement;
use App\Models\FinancialTransaction;
use App\Models\MerchantPolicyAcceptance;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\GrowthActivityNotification;
use App\Notifications\SubscriptionExpiryNotification;
use App\Services\RestaurantMarketplaceEligibilityService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        RolePermissionSeeder::class,
        SubscriptionPlanSeeder::class,
        SiteSettingsAndPagesSeeder::class,
    ]);
});

function createStackingContext(): array
{
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Stacking Kitchen',
        'slug' => 'stacking-kitchen-'.uniqid(),
        'phone' => '09510002222',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'stacking-main-'.uniqid(),
        'phone' => '09510002222',
        'address' => '123 Pyay Road, Kamayut',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8200,
        'longitude' => 96.1350,
        'delivery_radius_km' => 5.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $monthlyPlan = SubscriptionPlan::where('slug', 'starter')->firstOrFail();

    $yearlyPlan = SubscriptionPlan::updateOrCreate(['slug' => 'growth-yearly'], [
        'name' => 'Growth Yearly',
        'description' => 'Annual plan for expanding restaurants.',
        'price' => 750000.00,
        'commission_rate' => 12.00,
        'billing_cycle' => 'yearly',
        'is_lifetime' => false,
        'max_branches' => 3,
        'max_menu_items' => 80,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
        'priority_support' => false,
    ]);

    $lifetimePlan = SubscriptionPlan::updateOrCreate(['slug' => 'founder-lifetime'], [
        'name' => 'Founder Lifetime',
        'description' => 'One-time lifetime access plan.',
        'price' => 2500000.00,
        'commission_rate' => 6.00,
        'billing_cycle' => 'lifetime',
        'is_lifetime' => true,
        'max_branches' => 20,
        'max_menu_items' => 500,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
        'priority_support' => true,
    ]);

    return compact('admin', 'owner', 'restaurant', 'branch', 'monthlyPlan', 'yearlyPlan', 'lifetimePlan');
}

it('activates a first monthly subscription immediately and records invoice and ledger entry', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();

        $subRes = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertCreated();

        $subscription = RestaurantSubscription::findOrFail($subRes->json('data.id'));
        $invoice = SubscriptionInvoice::findOrFail($subRes->json('invoice.id'));

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subscription), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-FIRST-001',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $subscription->refresh();
        $invoice->refresh();

        expect($subscription->starts_at->toDateTimeString())->toBe('2026-03-10 10:00:00')
            ->and($subscription->ends_at->toDateTimeString())->toBe('2026-04-10 10:00:00')
            ->and($subscription->isActive())->toBeTrue()
            ->and($invoice->status)->toBe(SubscriptionInvoice::STATUS_PAID)
            ->and(app(RestaurantMarketplaceEligibilityService::class)->canAppearInMarketplace($ctx['restaurant']))->toBeTrue();

        $txCount = FinancialTransaction::where('idempotency_key', 'sub_invoice:'.$invoice->id.':paid')->count();
        expect($txCount)->toBe(1);
    } finally {
        Carbon::setTestNow();
    }
});

it('automatically stacks monthly and yearly renewals after the latest active or scheduled end date', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();

        // 1. Activate first Monthly subscription: 2026-03-10 10:00:00 -> 2026-04-10 10:00:00
        $sub1Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub1Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-STK-001',
            ])
            ->assertOk();

        // 2. Five days later, owner renews with another Monthly plan -> stacks after 2026-04-10 10:00:00
        Carbon::setTestNow(Carbon::parse('2026-03-15 14:30:00'));

        $sub2Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub2Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-STK-002',
            ])
            ->assertOk();

        // 3. Same day, owner queues a Yearly upgrade -> stacks after sub2 ends_at (2026-05-10 10:00:00)
        $sub3Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['yearlyPlan']->id,
                'payment_method' => 'bank_transfer',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub3Id), [
                'status' => 'active',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-STK-003',
            ])
            ->assertOk();

        $sub1 = RestaurantSubscription::findOrFail($sub1Id);
        $sub2 = RestaurantSubscription::findOrFail($sub2Id);
        $sub3 = RestaurantSubscription::findOrFail($sub3Id);

        expect($sub1->starts_at->toDateTimeString())->toBe('2026-03-10 10:00:00')
            ->and($sub1->ends_at->toDateTimeString())->toBe('2026-04-10 10:00:00')
            ->and($sub1->isActive())->toBeTrue()
            ->and($sub2->starts_at->toDateTimeString())->toBe('2026-04-10 10:00:00')
            ->and($sub2->ends_at->toDateTimeString())->toBe('2026-05-10 10:00:00')
            ->and($sub2->isScheduled())->toBeTrue()
            ->and($sub2->isActive())->toBeFalse()
            ->and($sub3->starts_at->toDateTimeString())->toBe('2026-05-10 10:00:00')
            ->and($sub3->ends_at->toDateTimeString())->toBe('2027-05-10 10:00:00')
            ->and($sub3->isScheduled())->toBeTrue();

        // Restaurant subscription index exposes active plan and ordered scheduled plans
        $this->actingAs($ctx['owner'])
            ->getJson(route('restaurant.subscriptions.index'))
            ->assertOk()
            ->assertJsonPath('active_subscription.id', $sub1->id)
            ->assertJsonPath('scheduled_subscription.id', $sub2->id)
            ->assertJsonCount(2, 'scheduled_subscriptions')
            ->assertJsonPath('scheduled_subscriptions.0.id', $sub2->id)
            ->assertJsonPath('scheduled_subscriptions.1.id', $sub3->id)
            ->assertJsonPath('eligibility.marketplace_eligible', true);
    } finally {
        Carbon::setTestNow();
    }
});

it('transitions seamlessly to a stacked plan at expiry and prevents expiry command from pausing ads or alerting interruption', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);

        // Active plan 1
        $sub1Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['monthlyPlan']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub1Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-HANDOFF-1',
            ])
            ->assertOk();

        // Stacked renewal plan 2 (starts 2026-04-10 10:00:00)
        $sub2Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['yearlyPlan']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub2Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-HANDOFF-2',
            ])
            ->assertOk();

        // Active paid ad running on the restaurant
        $placement = AdvertisingPlacement::create([
            'name' => 'Home Banner',
            'code' => 'home_banner',
            'max_concurrent_ads' => 5,
            'display_order' => 1,
            'is_active' => true,
        ]);

        $ad = Advertisement::create([
            'name' => 'Continuous Campaign',
            'advertiser_type' => 'restaurant',
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'advertising_placement_id' => $placement->id,
            'ad_type' => 'home_banner',
            'is_house_ad' => false,
            'title' => 'Order Fresh',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addMonths(2),
            'price_snapshot' => 20000,
            'payment_status' => Advertisement::PAYMENT_PAID,
            'approval_status' => Advertisement::APPROVAL_APPROVED,
            'publication_status' => Advertisement::PUB_ACTIVE,
        ]);

        // 2 days before plan 1 expires: hourly expiry command should NOT send interruption reminder because plan 2 is queued
        Carbon::setTestNow(Carbon::parse('2026-04-08 10:00:00'));
        $this->artisan('subscriptions:sync-expiry')->assertSuccessful();
        Notification::assertNotSentTo($ctx['owner'], SubscriptionExpiryNotification::class);

        // Exact handoff moment (2026-04-10 10:00:00): sub2 is immediately active with zero downtime
        Carbon::setTestNow(Carbon::parse('2026-04-10 10:00:00'));
        $eligibility->invalidateCache($ctx['restaurant']->id);

        expect($eligibility->activeValidSubscription($ctx['restaurant'])?->id)->toBe($sub2Id)
            ->and($eligibility->canAppearInMarketplace($ctx['restaurant']))->toBeTrue();

        // Run hourly expiry command after handoff
        Carbon::setTestNow(Carbon::parse('2026-04-10 10:05:00'));
        $this->artisan('subscriptions:sync-expiry')->assertSuccessful();

        expect(RestaurantSubscription::findOrFail($sub1Id)->status)->toBe('expired')
            ->and(RestaurantSubscription::findOrFail($sub2Id)->status)->toBe('active')
            ->and($eligibility->activeValidSubscription($ctx['restaurant'])?->id)->toBe($sub2Id)
            ->and($eligibility->canAppearInMarketplace($ctx['restaurant']))->toBeTrue()
            ->and($ad->refresh()->publication_status)->toBe(Advertisement::PUB_ACTIVE);

        Notification::assertNotSentTo($ctx['owner'], SubscriptionExpiryNotification::class);
        Notification::assertNotSentTo($ctx['owner'], GrowthActivityNotification::class);
    } finally {
        Carbon::setTestNow();
    }
});

it('activates lifetime subscriptions with null ends_at and blocks duplicate subscriptions while lifetime is active or scheduled', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);

        // Create two pending subscriptions beforehand to also test admin-side guard
        $lifetimeSubId = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['lifetimePlan']->id,
                'payment_method' => 'bank_transfer',
            ])
            ->assertCreated()
            ->json('data.id');

        // Seed an extra pending subscription row to also test the admin-side lifetime guard
        $extraPendingId = RestaurantSubscription::create([
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'subscription_plan_id' => $ctx['monthlyPlan']->id,
            'max_branches_snapshot' => $ctx['monthlyPlan']->max_branches,
            'max_menu_items_snapshot' => $ctx['monthlyPlan']->max_menu_items,
            'commission_rate_snapshot' => $ctx['monthlyPlan']->commission_rate,
            'status' => 'pending',
        ])->id;

        // Even if ends_at is provided on a lifetime plan, backend forces ends_at = null
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $lifetimeSubId), [
                'status' => 'active',
                'ends_at' => '2026-12-31 23:59:59',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-LIFE-001',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.ends_at', null);

        $lifetimeSub = RestaurantSubscription::findOrFail($lifetimeSubId);
        expect($lifetimeSub->starts_at->toDateTimeString())->toBe('2026-03-10 10:00:00')
            ->and($lifetimeSub->ends_at)->toBeNull()
            ->and($lifetimeSub->isActive())->toBeTrue();

        // Restaurant cannot request another subscription when Lifetime is active
        $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This restaurant already has an active lifetime subscription.');

        // Admin cannot accidentally activate a pre-existing pending subscription when Lifetime is active
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $extraPendingId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-DUP-001',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This restaurant already has an active lifetime subscription.');

        // Still active 5 years later and never expired by sync-expiry
        Carbon::setTestNow(Carbon::parse('2031-03-10 10:00:00'));
        $this->artisan('subscriptions:sync-expiry')->assertSuccessful();
        $eligibility->invalidateCache($ctx['restaurant']->id);

        expect($lifetimeSub->refresh()->status)->toBe('active')
            ->and($eligibility->canAppearInMarketplace($ctx['restaurant']))->toBeTrue();
    } finally {
        Carbon::setTestNow();
    }
});

it('ignores pending, expired, cancelled, and suspended subscriptions when computing stack start date', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();

        // Cancelled with future ends_at
        RestaurantSubscription::create([
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'subscription_plan_id' => $ctx['monthlyPlan']->id,
            'max_branches_snapshot' => 1,
            'max_menu_items_snapshot' => 20,
            'status' => 'cancelled',
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->addDays(25),
        ]);

        // Suspended with future ends_at
        RestaurantSubscription::create([
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'subscription_plan_id' => $ctx['monthlyPlan']->id,
            'max_branches_snapshot' => 1,
            'max_menu_items_snapshot' => 20,
            'status' => 'suspended',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addDays(28),
        ]);

        // Expired (past ends_at, even if status is still 'active' before cron runs)
        RestaurantSubscription::create([
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'subscription_plan_id' => $ctx['monthlyPlan']->id,
            'max_branches_snapshot' => 1,
            'max_menu_items_snapshot' => 20,
            'status' => 'active',
            'starts_at' => now()->subMonths(2),
            'ends_at' => now()->subMinute(),
        ]);

        // Another pending subscription
        RestaurantSubscription::create([
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'subscription_plan_id' => $ctx['monthlyPlan']->id,
            'max_branches_snapshot' => 1,
            'max_menu_items_snapshot' => 20,
            'status' => 'pending',
        ]);

        // New pending subscription activated now should start immediately at now()
        $subId = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-CLEAN-001',
            ])
            ->assertOk();

        $activated = RestaurantSubscription::findOrFail($subId);
        expect($activated->starts_at->toDateTimeString())->toBe('2026-03-10 10:00:00')
            ->and($activated->ends_at->toDateTimeString())->toBe('2026-04-10 10:00:00');
    } finally {
        Carbon::setTestNow();
    }
});

it('preserves admin custom start date, enforces payment requirements, and prevents duplicate ledger entries', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);

        $subRes = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['yearlyPlan']->id,
                'payment_method' => 'bank_transfer',
            ])
            ->assertCreated();

        $subscription = RestaurantSubscription::findOrFail($subRes->json('data.id'));
        $invoice = SubscriptionInvoice::findOrFail($subRes->json('invoice.id'));

        // Without payment_reference and unpaid invoice -> 422
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subscription), [
                'status' => 'active',
                'starts_at' => '2026-03-20 09:00:00',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Verified payment reference or a paid subscription invoice is required before activating a paid subscription.');

        // Mark invoice paid first via invoice endpoint -> creates 1 ledger transaction
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscription-invoices.pay', $invoice), [
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-PREPAID-001',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', SubscriptionInvoice::STATUS_PAID);

        // Invalid custom ends_at <= starts_at -> 422
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subscription), [
                'status' => 'active',
                'starts_at' => '2026-03-20 09:00:00',
                'ends_at' => '2026-03-19 09:00:00',
            ])
            ->assertStatus(422);

        // Activate with custom starts_at (no need to re-send payment_reference because invoice is already paid)
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subscription), [
                'status' => 'active',
                'starts_at' => '2026-03-20 09:00:00',
            ])
            ->assertOk();

        // Repeated status=active call must not duplicate ledger entries or shift dates
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subscription), [
                'status' => 'active',
            ])
            ->assertOk();

        $subscription->refresh();
        expect($subscription->starts_at->toDateTimeString())->toBe('2026-03-20 09:00:00')
            ->and($subscription->ends_at->toDateTimeString())->toBe('2027-03-20 09:00:00')
            ->and(FinancialTransaction::where('idempotency_key', 'sub_invoice:'.$invoice->id.':paid')->count())->toBe(1);

        // Before custom starts_at -> scheduled only, NOT yet eligible for marketplace
        expect($eligibility->canAppearInMarketplace($ctx['restaurant']))->toBeFalse()
            ->and($eligibility->getEligibilityFailureReason($ctx['restaurant']))->toContain('scheduled to start');

        // At custom starts_at -> automatically becomes marketplace eligible
        Carbon::setTestNow(Carbon::parse('2026-03-20 09:00:00'));
        $eligibility->invalidateCache($ctx['restaurant']->id);

        expect($eligibility->canAppearInMarketplace($ctx['restaurant']))->toBeTrue()
            ->and($eligibility->getEligibilityFailureReason($ctx['restaurant']))->toBeNull();
    } finally {
        Carbon::setTestNow();
    }
});

it('still expires subscriptions and pauses paid ads when no stacked renewal exists', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);

        $subId = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $ctx['monthlyPlan']->id])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-SOLO-001',
            ])
            ->assertOk();

        $placement = AdvertisingPlacement::create([
            'name' => 'Offers Banner',
            'code' => 'offers_banner',
            'max_concurrent_ads' => 5,
            'display_order' => 1,
            'is_active' => true,
        ]);

        $ad = Advertisement::create([
            'name' => 'Solo Campaign',
            'advertiser_type' => 'restaurant',
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'advertising_placement_id' => $placement->id,
            'ad_type' => 'offers_banner',
            'is_house_ad' => false,
            'title' => 'Lunch Deal',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addMonths(2),
            'price_snapshot' => 10000,
            'payment_status' => Advertisement::PAYMENT_PAID,
            'approval_status' => Advertisement::APPROVAL_APPROVED,
            'publication_status' => Advertisement::PUB_ACTIVE,
        ]);

        // Past expiry with no stacked renewal
        Carbon::setTestNow(Carbon::parse('2026-04-10 10:05:00'));
        $this->artisan('subscriptions:sync-expiry')->assertSuccessful();

        expect(RestaurantSubscription::findOrFail($subId)->status)->toBe('expired')
            ->and($ad->refresh()->publication_status)->toBe(Advertisement::PUB_PAUSED)
            ->and($eligibility->canAppearInMarketplace($ctx['restaurant']))->toBeFalse();

        Notification::assertSentTo($ctx['owner'], SubscriptionExpiryNotification::class);
        Notification::assertSentTo($ctx['owner'], GrowthActivityNotification::class);
    } finally {
        Carbon::setTestNow();
    }
});

it('stacks a lifetime upgrade after an active monthly plan and blocks further subscriptions once lifetime is scheduled', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createStackingContext();
        $eligibility = app(RestaurantMarketplaceEligibilityService::class);

        // Activate monthly plan: 2026-03-10 -> 2026-04-10
        $monthlySubId = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $monthlySubId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-ML-1',
            ])
            ->assertOk();

        // Queue lifetime plan -> stacks after 2026-04-10 with ends_at = null
        $lifetimeSubId = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['lifetimePlan']->id,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $lifetimeSubId), [
                'status' => 'active',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-ML-2',
            ])
            ->assertOk();

        $lifetimeSub = RestaurantSubscription::findOrFail($lifetimeSubId);
        expect($lifetimeSub->starts_at->toDateTimeString())->toBe('2026-04-10 10:00:00')
            ->and($lifetimeSub->ends_at)->toBeNull()
            ->and($lifetimeSub->isScheduled())->toBeTrue();

        // Another subscription request is blocked because lifetime is already scheduled
        $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This restaurant already has an active lifetime subscription.');

        // On 2026-04-10 10:00:00, lifetime seamlessly becomes active
        Carbon::setTestNow(Carbon::parse('2026-04-10 10:00:00'));
        $this->artisan('subscriptions:sync-expiry')->assertSuccessful();
        $eligibility->invalidateCache($ctx['restaurant']->id);

        expect(RestaurantSubscription::findOrFail($monthlySubId)->status)->toBe('expired')
            ->and($eligibility->activeValidSubscription($ctx['restaurant'])?->id)->toBe($lifetimeSubId)
            ->and($eligibility->canAppearInMarketplace($ctx['restaurant']))->toBeTrue();
    } finally {
        Carbon::setTestNow();
    }
});

