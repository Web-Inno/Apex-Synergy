<?php

use App\Models\AuditLog;
use App\Models\MmpayCollectionAttempt;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Location\CoverageService;
use App\Services\MmpayCollectionService;
use App\Services\MmpayService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MMPay\MMPay;

uses(RefreshDatabase::class);

function seedSimplifiedSubContext(): array
{
    test()->seed(RolePermissionSeeder::class);

    config()->set('services.mmpay', [
        'app_id' => 'MM49404511',
        'publishable_key' => 'pk_test_12345',
        'secret_key' => 'sk_test_secret_98765',
        'api_base_url' => 'https://ezapi.myanmyanpay.com',
        'callback_url' => 'https://sandbox.example.com/api/mmpay/webhook',
        'mode' => 'sandbox',
    ]);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Simplified Kitchen',
        'slug' => 'simplified-kitchen',
        'phone' => '09111222444',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'simplified-main',
        'phone' => '09111222445',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 12.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $monthlyPlan = SubscriptionPlan::create([
        'name' => 'Growth Monthly',
        'slug' => 'growth',
        'price' => 30000,
        'commission_rate' => 12,
        'billing_cycle' => 'monthly',
        'max_branches' => 3,
        'is_lifetime' => false,
        'is_active' => true,
    ]);

    $lifetimePlan = SubscriptionPlan::create([
        'name' => 'Partner Lifetime',
        'slug' => 'enterprise',
        'price' => 500000,
        'commission_rate' => 8,
        'billing_cycle' => 'lifetime',
        'max_branches' => 10,
        'is_lifetime' => true,
        'is_active' => true,
    ]);

    $freePlan = SubscriptionPlan::create([
        'name' => 'Starter Free',
        'slug' => 'free',
        'price' => 0,
        'commission_rate' => 18,
        'billing_cycle' => 'monthly',
        'max_branches' => 1,
        'is_lifetime' => false,
        'is_active' => true,
    ]);

    return compact('admin', 'owner', 'customer', 'restaurant', 'branch', 'monthlyPlan', 'lifetimePlan', 'freePlan');
}

it('calculates new subscription start and end server-side and rejects forged dates or payment bypasses', function () {
    Carbon::setTestNow(Carbon::parse('2026-05-01 08:00:00', config('app.timezone', 'UTC')));

    try {
        $ctx = seedSimplifiedSubContext();

        $subRes = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
            ])
            ->assertCreated();

        $subscriptionId = $subRes->json('data.id');
        $invoiceId = $subRes->json('invoice.id');

        // Unpaid manual activation is rejected
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $subscriptionId), [
                'status' => 'active',
            ])
            ->assertStatus(422);

        // Forged dates and manual payment fields are rejected
        foreach ([
            ['starts_at' => '2026-01-01'],
            ['ends_at' => '2030-01-01'],
            ['payment_method' => 'bank_transfer'],
            ['payment_reference' => 'FAKE-REF-1'],
        ] as $forged) {
            $this->actingAs($ctx['admin'])
                ->patchJson(route('admin.subscriptions.status', $subscriptionId), array_merge(['status' => 'active'], $forged))
                ->assertStatus(422);
        }

        // Manual admin markPaid on invoice is disabled
        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscription-invoices.pay', $invoiceId), [
                'payment_method' => 'bank_transfer',
                'payment_reference' => 'MANUAL-001',
            ])
            ->assertStatus(422);

        // Verified MMQR settlement activates subscription with server-calculated dates
        $attempt = MmpayCollectionAttempt::create([
            'payable_type' => MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE,
            'payable_id' => $invoiceId,
            'gateway_order_id' => 'COL-SUB-SIMPLIFY-1',
            'amount_mmk' => 30000,
            'currency' => 'MMK',
            'status' => MmpayCollectionAttempt::STATUS_PENDING,
            'initiated_by' => $ctx['owner']->id,
            'provider_status' => 'PENDING',
            'expires_at' => now()->addMinutes(15),
        ]);

        app(MmpayCollectionService::class)->handleGatewayOutcome($attempt->gateway_order_id, 'SUCCESS', [
            'orderId' => $attempt->gateway_order_id,
            'amount' => 30000,
            'currency' => 'MMK',
            'status' => 'SUCCESS',
            'vendorQrRefId' => 'VQR-SIMPLIFY-1',
        ]);

        $subscription = RestaurantSubscription::findOrFail($subscriptionId);
        expect($subscription->status)->toBe('active')
            ->and($subscription->starts_at)->not->toBeNull()
            ->and($subscription->ends_at)->not->toBeNull()
            ->and($subscription->starts_at->copy()->addMonthNoOverflow()->equalTo($subscription->ends_at))->toBeTrue();
    } finally {
        Carbon::setTestNow();
    }
});

it('stacks paid renewal after existing active coverage without overlap and supports lifetime plans', function () {
    Carbon::setTestNow(Carbon::parse('2026-06-01 09:00:00', config('app.timezone', 'UTC')));

    try {
        $ctx = seedSimplifiedSubContext();

        $active = RestaurantSubscription::create([
            'restaurant_profile_id' => $ctx['restaurant']->id,
            'subscription_plan_id' => $ctx['monthlyPlan']->id,
            'max_branches_snapshot' => 3,
            'commission_rate_snapshot' => 12,
            'status' => 'active',
            'is_complimentary' => true,
            'starts_at' => Carbon::parse('2026-05-15 10:00:00'),
            'ends_at' => Carbon::parse('2026-06-15 10:00:00'),
        ]);

        $renewalRes = $this->actingAs($ctx['owner'])
            ->postJson(route('restaurant.subscriptions.store'), [
                'subscription_plan_id' => $ctx['monthlyPlan']->id,
            ])
            ->assertCreated();

        $renewalId = $renewalRes->json('data.id');
        $renewalInvoiceId = $renewalRes->json('invoice.id');

        $attempt = MmpayCollectionAttempt::create([
            'payable_type' => MmpayCollectionAttempt::TYPE_SUBSCRIPTION_INVOICE,
            'payable_id' => $renewalInvoiceId,
            'gateway_order_id' => 'COL-SUB-STACK-1',
            'amount_mmk' => 30000,
            'currency' => 'MMK',
            'status' => MmpayCollectionAttempt::STATUS_PENDING,
            'initiated_by' => $ctx['owner']->id,
            'provider_status' => 'PENDING',
            'expires_at' => now()->addMinutes(15),
        ]);

        app(MmpayCollectionService::class)->handleGatewayOutcome($attempt->gateway_order_id, 'SUCCESS', [
            'orderId' => $attempt->gateway_order_id,
            'amount' => 30000,
            'currency' => 'MMK',
            'status' => 'SUCCESS',
            'vendorQrRefId' => 'VQR-STACK-1',
        ]);

        $renewal = RestaurantSubscription::findOrFail($renewalId);
        expect($renewal->status)->toBe('active')
            ->and($renewal->starts_at->equalTo($active->ends_at))->toBeTrue()
            ->and($renewal->ends_at->equalTo($active->ends_at->copy()->addMonthNoOverflow()))->toBeTrue();

        // Lifetime plan activation sets ends_at = null (tested on a second restaurant)
        $owner2 = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
        $restaurant2 = RestaurantProfile::create([
            'user_id' => $owner2->id,
            'name' => 'Lifetime Kitchen',
            'slug' => 'lifetime-kitchen',
            'phone' => '09111222499',
            'approval_status' => 'approved',
        ]);

        $lifeSub = RestaurantSubscription::create([
            'restaurant_profile_id' => $restaurant2->id,
            'subscription_plan_id' => $ctx['lifetimePlan']->id,
            'max_branches_snapshot' => 10,
            'commission_rate_snapshot' => 8,
            'status' => 'pending',
        ]);

        $this->actingAs($ctx['admin'])
            ->patchJson(route('admin.subscriptions.status', $lifeSub), [
                'status' => 'active',
                'is_complimentary' => true,
                'activation_reason' => 'VIP partner',
            ])
            ->assertOk();

        expect($lifeSub->refresh()->status)->toBe('active')
            ->and($lifeSub->ends_at)->toBeNull();
    } finally {
        Carbon::setTestNow();
    }
});

it('handles complimentary and free plan activation with audit logging and permission enforcement', function () {
    $ctx = seedSimplifiedSubContext();

    // Free plan activates directly on request
    $freeRes = $this->actingAs($ctx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), [
            'subscription_plan_id' => $ctx['freePlan']->id,
        ])
        ->assertCreated();

    $freeSubId = $freeRes->json('data.id');

    $this->actingAs($ctx['customer'])
        ->patchJson(route('admin.subscriptions.status', $freeSubId), [
            'status' => 'active',
            'is_complimentary' => true,
        ])
        ->assertForbidden();

    $this->actingAs($ctx['admin'])
        ->patchJson(route('admin.subscriptions.status', $freeSubId), [
            'status' => 'active',
            'activation_reason' => 'Starter plan activation',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    $audit = AuditLog::query()
        ->where('auditable_type', RestaurantSubscription::class)
        ->where('auditable_id', $freeSubId)
        ->latest('id')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->new_values['activation_reason'])->toBe('Starter plan activation');
});

it('exposes plan reach entitlement in admin subscription payloads and enforces branch coverage radius cap', function () {
    $ctx = seedSimplifiedSubContext();

    $sub = RestaurantSubscription::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'subscription_plan_id' => $ctx['monthlyPlan']->id, // 'growth' => 5.0 km
        'max_branches_snapshot' => 3,
        'commission_rate_snapshot' => 12,
        'status' => 'active',
        'is_complimentary' => true,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $this->actingAs($ctx['admin'])
        ->getJson(route('admin.subscriptions.show', $sub))
        ->assertOk()
        ->assertJsonPath('data.plan.max_delivery_radius_km', 5);

    $this->actingAs($ctx['admin'])
        ->getJson(route('admin.subscriptions.index'))
        ->assertOk()
        ->assertJsonPath('data.0.plan.max_delivery_radius_km', 5);

    // Branch has delivery_radius_km = 12, but active Growth plan caps effective reach at 5 km
    $effectiveRadius = app(CoverageService::class)->effectiveRadiusKm($ctx['branch']);
    expect($effectiveRadius)->toBe(5.0);
});
