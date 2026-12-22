<?php

use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class]);
});

function createBladeSubscriptionContext(): array
{
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $otherOwner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Spoon',
        'slug' => 'golden-spoon-'.uniqid(),
        'phone' => '09520001111',
        'approval_status' => 'approved',
    ]);

    RestaurantProfile::create([
        'user_id' => $otherOwner->id,
        'name' => 'Silver Fork',
        'slug' => 'silver-fork-'.uniqid(),
        'phone' => '09520002222',
        'approval_status' => 'approved',
    ]);

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Yangon Central',
        'slug' => 'yangon-central-'.uniqid(),
        'phone' => '09520001111',
        'address' => '10 Sule Pagoda Road',
        'city' => 'Yangon',
        'township' => 'Kyauktada',
        'latitude' => 16.7745,
        'longitude' => 96.1588,
        'delivery_radius_km' => 5.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $starter = SubscriptionPlan::where('slug', 'starter')->firstOrFail();
    $pro = SubscriptionPlan::where('slug', 'pro')->firstOrFail();

    $yearly = SubscriptionPlan::updateOrCreate(['slug' => 'pro-yearly'], [
        'name' => 'Pro Yearly',
        'description' => 'Annual Pro plan with priority support.',
        'price' => 1800000.00,
        'commission_rate' => 7.50,
        'billing_cycle' => 'yearly',
        'is_lifetime' => false,
        'max_branches' => 10,
        'max_menu_items' => 250,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
        'priority_support' => true,
    ]);

    $lifetime = SubscriptionPlan::updateOrCreate(['slug' => 'partner-lifetime'], [
        'name' => 'Partner Lifetime',
        'description' => 'Lifetime merchant membership.',
        'price' => 3000000.00,
        'commission_rate' => 5.00,
        'billing_cycle' => 'lifetime',
        'is_lifetime' => true,
        'max_branches' => 25,
        'max_menu_items' => 500,
        'is_active' => true,
        'analytics_enabled' => true,
        'promotional_tools_enabled' => true,
        'priority_support' => true,
    ]);

    return compact('admin', 'owner', 'otherOwner', 'customer', 'restaurant', 'starter', 'pro', 'yearly', 'lifetime');
}

it('renders the partner subscription dashboard page wired to existing backend endpoints and confirmation modal', function () {
    $ctx = createBladeSubscriptionContext();

    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.pages.subscriptions.index'))
        ->assertOk()
        ->assertSee('Subscriptions &amp; Plans', false)
        ->assertSee('Marketplace Eligibility')
        ->assertSee('Upcoming Stacked Subscriptions')
        ->assertSee('Available Subscription Plans')
        ->assertSee('Subscription History')
        ->assertSee('Confirm Subscription Request')
        ->assertSee('Select Payment Method')
        ->assertSee(Js::from(route('restaurant.subscriptions.index'))->toHtml(), false)
        ->assertSee(Js::from(route('restaurant.subscription-plans.index'))->toHtml(), false)
        ->assertSee(Js::from(route('restaurant.subscription-invoices.index'))->toHtml(), false)
        ->assertSee(Js::from(route('restaurant.subscriptions.store'))->toHtml(), false);

    // Non-JSON GET to /restaurant/subscriptions also renders the same Blade page cleanly
    $this->actingAs($ctx['owner'])
        ->get(route('restaurant.subscriptions.index'))
        ->assertOk()
        ->assertSee('Confirm Subscription Request');

    // Customer cannot access partner subscription pages
    $this->actingAs($ctx['customer'])
        ->get(route('restaurant.pages.subscriptions.index'))
        ->assertForbidden();
});

it('renders subscription detail page with scheduled status, commission snapshot, and invoice metadata while enforcing ownership', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createBladeSubscriptionContext();

        // Active subscription
        $sub1Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['starter']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub1Id), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-DETAIL-001',
            ])
            ->assertOk();

        // Stacked scheduled yearly renewal
        $sub2Res = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['yearly']->id,
                'payment_method' => 'bank_transfer',
            ])
            ->assertCreated();

        $sub2Id = $sub2Res->json('data.id');
        $inv2Number = $sub2Res->json('invoice.invoice_number');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $sub2Id), [
                'status' => 'active',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-DETAIL-002',
            ])
            ->assertOk();

        $sub2 = RestaurantSubscription::findOrFail($sub2Id);

        // Owning restaurant sees Scheduled status, commission snapshot, and linked invoice details
        $this->actingAs($ctx['owner'])
            ->get(route('restaurant.pages.subscriptions.show', $sub2))
            ->assertOk()
            ->assertSee('Pro Yearly')
            ->assertSee('Scheduled')
            ->assertSee('7.5%')
            ->assertSee($inv2Number)
            ->assertSee('BANK-DETAIL-002')
            ->assertSee('1,800,000 MMK');

        // Another restaurant owner receives 403 Forbidden
        $this->actingAs($ctx['otherOwner'])
            ->get(route('restaurant.pages.subscriptions.show', $sub2))
            ->assertForbidden();
    } finally {
        Carbon::setTestNow();
    }
});

it('exposes complete backend payloads consumed by the subscription dashboard, plan cards, and invoices tabs', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00'));

    try {
        $ctx = createBladeSubscriptionContext();

        // 1. Activate Pro plan
        $activeSubId = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['pro']->id,
                'payment_method' => 'kbzpay',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $activeSubId), [
                'status' => 'active',
                'payment_method' => 'kbzpay',
                'payment_reference' => 'KBZ-UI-001',
            ])
            ->assertOk();

        // 2. Stack Pro Yearly plan
        $queued1Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['yearly']->id,
                'payment_method' => 'wavepay',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $queued1Id), [
                'status' => 'active',
                'payment_method' => 'wavepay',
                'payment_reference' => 'WAVE-UI-002',
            ])
            ->assertOk();

        // 3. Stack Partner Lifetime plan after Pro Yearly
        $queued2Id = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['lifetime']->id,
                'payment_method' => 'bank_transfer',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $queued2Id), [
                'status' => 'active',
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'BANK-UI-003',
            ])
            ->assertOk();

        // Verify /restaurant/subscriptions JSON fields for dashboard + chronological queue
        $this->actingAs($ctx['owner'])
            ->getJson(route('restaurant.subscriptions.index'))
            ->assertOk()
            ->assertJsonPath('active_subscription.id', $activeSubId)
            ->assertJsonPath('scheduled_subscription.id', $queued1Id)
            ->assertJsonCount(2, 'scheduled_subscriptions')
            ->assertJsonPath('scheduled_subscriptions.0.id', $queued1Id)
            ->assertJsonPath('scheduled_subscriptions.1.id', $queued2Id)
            ->assertJsonPath('eligibility.marketplace_eligible', true)
            ->assertJsonPath('eligibility.can_create_promotions', true)
            ->assertJsonPath('eligibility.can_view_advanced_reports', true)
            ->assertJsonStructure([
                'data',
                'active_subscription' => ['id', 'starts_at', 'ends_at', 'commission_rate_snapshot', 'plan', 'invoice'],
                'scheduled_subscription' => ['id', 'starts_at', 'ends_at', 'plan'],
                'scheduled_subscriptions',
                'eligibility' => [
                    'marketplace_eligible',
                    'failure_reason',
                    'remaining_days',
                    'delivery_radius_km',
                    'can_create_promotions',
                    'can_view_advanced_reports',
                ],
            ]);

        // Verify /restaurant/subscription-plans JSON fields for plan selection cards
        $this->actingAs($ctx['owner'])
            ->getJson(route('restaurant.subscription-plans.index'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'slug',
                        'price',
                        'commission_rate',
                        'billing_cycle',
                        'is_lifetime',
                        'max_branches',
                        'max_menu_items',
                        'analytics_enabled',
                        'promotional_tools_enabled',
                        'priority_support',
                    ],
                ],
            ]);

        // Verify /restaurant/subscription-invoices JSON fields for invoices tab
        $this->actingAs($ctx['owner'])
            ->getJson(route('restaurant.subscription-invoices.index'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.status', SubscriptionInvoice::STATUS_PAID)
            ->assertJsonPath('data.0.payment_reference', 'BANK-UI-003')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'invoice_number',
                        'amount',
                        'billing_cycle',
                        'status',
                        'payment_method',
                        'payment_reference',
                        'issued_at',
                        'due_at',
                        'paid_at',
                        'plan',
                    ],
                ],
            ]);
    } finally {
        Carbon::setTestNow();
    }
});
