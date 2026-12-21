<?php

use App\Models\CodRemittance;
use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\FinancialTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\TaxLiability;
use App\Models\User;
use App\Services\Finance\FinancialLedgerService;
use App\Services\Finance\SettlementGenerationService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class]);
});

it('enforces COD collection validation, failed payment sync, and blocks rider payout until COD remitted', function () {
    $rider = User::factory()->create(['role_id' => Role::where('slug', 'delivery_partner')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'COD Check',
        'slug' => 'cod-check',
        'phone' => '09111222333',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'cod-check-main',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.805,
        'longitude' => 96.150,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $rider->id,
        'vehicle_type' => 'motorcycle',
        'vehicle_number' => 'YGN-5555',
        'verification_status' => 'approved',
        'is_available' => true,
    ]);

    $order = Order::create([
        'order_number' => 'ORD-COD-FAIL',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 15.0,
        'commission_amount' => 1500,
        'order_status' => 'on_the_way',
        'payment_status' => 'unpaid',
        'payment_method' => 'cash_on_delivery',
        'recipient_name' => 'Customer',
        'recipient_phone' => '09111222333',
        'delivery_address' => 'Yangon',
    ]);

    $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'cash_on_delivery', 'amount' => 12000, 'status' => 'pending']);

    $delivery = Delivery::create([
        'order_id' => $order->id,
        'delivery_partner_id' => $partner->id,
        'tracking_token' => 'trk_cod_fail',
        'delivery_earning' => 1500,
        'status' => 'on_the_way',
        'assigned_at' => now()->subMinutes(10),
    ]);

    // Failed COD delivery marks payment failed
    $this->actingAs($rider)
        ->patchJson(route('delivery.deliveries.status', $delivery), [
            'status' => 'failed',
            'remarks' => 'Customer unreachable',
        ])
        ->assertOk();

    expect($payment->refresh()->status)->toBe('failed')
        ->and($order->refresh()->payment_status)->toBe('failed');

    // Rider with pending COD remittance cannot receive monthly rider payout until verified
    app(FinancialLedgerService::class)->record([
        'user_id' => $rider->id,
        'rider_id' => $rider->id,
        'transaction_type' => FinancialTransaction::TYPE_RIDER_EARNING,
        'amount' => 1500,
        'idempotency_key' => 'rider:earn:codblock',
        'posted_at' => now(),
    ]);

    $remittance = CodRemittance::create([
        'delivery_partner_id' => $partner->id,
        'rider_id' => $rider->id,
        'order_id' => $order->id,
        'payment_id' => $payment->id,
        'amount_collected' => 12000,
        'status' => CodRemittance::STATUS_PENDING,
    ]);

    $blocked = app(SettlementGenerationService::class)->generateMonthlyRiderPayouts(
        CarbonImmutable::now()->startOfMonth(),
        CarbonImmutable::now()->endOfMonth()
    );
    expect($blocked)->toHaveCount(0);

    $remittance->update(['status' => CodRemittance::STATUS_VERIFIED, 'amount_remitted' => 12000]);

    $allowed = app(SettlementGenerationService::class)->generateMonthlyRiderPayouts(
        CarbonImmutable::now()->startOfMonth(),
        CarbonImmutable::now()->endOfMonth()
    );
    expect($allowed)->toHaveCount(1);
});

it('requires payment reference or complimentary authorization to activate paid subscription and blocks cross-jurisdiction tax remittance', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Sub Integrity',
        'slug' => 'sub-integrity',
        'phone' => '09111222555',
        'approval_status' => 'approved',
    ]);

    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    $sub = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'pending',
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
    ]);

    // Activation without payment_reference or is_complimentary fails with 422
    $this->actingAs($admin)
        ->patchJson(route('admin.subscriptions.status', $sub), ['status' => 'active'])
        ->assertStatus(422);

    // Activation with payment_reference succeeds
    $this->actingAs($admin)
        ->patchJson(route('admin.subscriptions.status', $sub), [
            'status' => 'active',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'KBZ-SUB-777',
            'activation_reason' => 'Bank slip verified',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    // Cross-jurisdiction tax remittance fails
    $liability = TaxLiability::create([
        'transaction_type' => 'food_sales',
        'jurisdiction' => 'TH',
        'collected_by' => 'platform',
        'taxable_base' => 10000,
        'tax_amount' => 700,
        'status' => TaxLiability::STATUS_ACCRUED,
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.tax.remittances.store'), [
            'tax_liability_ids' => [$liability->id],
            'jurisdiction' => 'MM',
        ])
        ->assertStatus(422);
});
