<?php

use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\FinancialTransaction;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\OrderTaxDetail;
use App\Models\Payment;
use App\Models\PublicPage;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\TaxLiability;
use App\Models\TaxRule;
use App\Models\TaxRuleScope;
use App\Models\User;
use App\Models\VerifiedOrderPhone;
use App\Models\Voucher;
use App\Services\Finance\FinancialReportingService;
use App\Services\Finance\TaxCalculationService;
use App\Services\OrderStatusService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class, SiteSettingsAndPagesSeeder::class]);
});

it('resolves active tax rules independently for every supported transaction scope', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $scopes = [
        TaxRuleScope::TX_FOOD_SALES,
        TaxRuleScope::TX_DELIVERY_FEES,
        TaxRuleScope::TX_SERVICE_FEES,
        TaxRuleScope::TX_RESTAURANT_COMMISSIONS,
        TaxRuleScope::TX_SUBSCRIPTION_FEES,
        TaxRuleScope::TX_ADVERTISEMENT_FEES,
        TaxRuleScope::TX_SPONSORSHIP_FEES,
    ];

    $this->actingAs($admin)
        ->postJson(route('admin.tax-rules.store'), [
            'name' => 'All scopes test tax',
            'code' => 'ALL_SCOPES_TEST',
            'tax_type' => 'commercial_tax',
            'rate_percent' => 5,
            'is_active' => true,
            'scopes' => array_map(fn (string $scope) => [
                'transaction_type' => $scope,
                'is_taxable' => true,
                'taxable_base_mode' => 'after_discount',
            ], $scopes),
        ])
        ->assertCreated();

    foreach ($scopes as $scope) {
        expect(app(TaxCalculationService::class)->calculate(10000, $scope))
            ->toMatchArray([
                'transaction_type' => $scope,
                'tax_amount' => 500.0,
                'gross_amount' => 10500.0,
            ]);
    }
});

it('calculates exclusive and inclusive taxes accurately and preserves historical order tax snapshots', function () {
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);

    // Unauthorized user cannot create tax rule
    $this->actingAs($customer)
        ->postJson(route('admin.tax-rules.store'), [
            'name' => 'Commercial Tax',
            'tax_type' => 'commercial_tax',
            'rate_percent' => 5.0,
            'scopes' => [['transaction_type' => TaxRuleScope::TX_FOOD_SALES]],
        ])
        ->assertForbidden();

    // Admin creates 5% exclusive commercial tax on food_sales (after discount)
    $ruleRes = $this->actingAs($admin)
        ->postJson(route('admin.tax-rules.store'), [
            'name' => 'Myanmar Commercial Tax 5%',
            'code' => 'MM_CT_5',
            'tax_type' => 'commercial_tax',
            'rate_percent' => 5.000,
            'jurisdiction' => 'MM',
            'is_inclusive' => false,
            'collection_responsibility' => 'platform',
            'scopes' => [
                [
                    'transaction_type' => TaxRuleScope::TX_FOOD_SALES,
                    'is_taxable' => true,
                    'taxable_base_mode' => 'after_discount',
                ],
            ],
        ])
        ->assertCreated();

    $taxRule = TaxRule::findOrFail($ruleRes->json('data.id'));

    // Also test inclusive calculation math
    $inclusiveRule = new TaxRule([
        'name' => 'Inclusive 5%',
        'tax_type' => 'vat',
        'rate_percent' => 5.000,
        'is_inclusive' => true,
        'collection_responsibility' => 'platform',
    ]);
    $incCalc = app(TaxCalculationService::class)->calculate(10500, TaxRuleScope::TX_FOOD_SALES, $inclusiveRule);
    expect($incCalc['taxable_base'])->toBe(10000.0)
        ->and($incCalc['tax_amount'])->toBe(500.0)
        ->and($incCalc['gross_amount'])->toBe(10500.0);

    // Setup restaurant + subscription + branch + item + voucher
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Tax Kitchen',
        'slug' => 'tax-kitchen',
        'phone' => '09111222333',
        'commission_rate' => 15.00,
        'approval_status' => 'approved',
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'tax-kitchen-main',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.8050,
        'longitude' => 96.1500,
        'delivery_radius_km' => 10.0,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $cat = MenuCategory::create(['restaurant_profile_id' => $restaurant->id, 'name' => 'Mains', 'sort_order' => 1, 'is_active' => true]);
    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $cat->id,
        'name' => 'Special Set',
        'slug' => 'special-set',
        'base_price' => 20000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    Voucher::create([
        'code' => 'DISC2000',
        'name' => '2000 Off',
        'discount_type' => 'fixed',
        'discount_value' => 2000,
        'minimum_order_amount' => 5000,
        'funded_by' => 'platform',
        'platform_share_pct' => 100,
        'starts_at' => now()->subHour(),
        'expires_at' => now()->addDays(5),
        'is_active' => true,
    ]);

    $address = CustomerAddress::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'recipient_name' => 'Tester',
        'contact_phone' => '+959111222333',
        'address_line' => 'Yangon',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8100,
        'longitude' => 96.1520,
        'is_default' => true,
    ]);

    VerifiedOrderPhone::create(['user_id' => $customer->id, 'phone' => '+959111222333', 'verified_at' => now()]);

    $cart = Cart::create(['user_id' => $customer->id, 'restaurant_branch_id' => $branch->id]);
    $cart->items()->create(['menu_item_id' => $item->id, 'quantity' => 1, 'unit_price' => 20000]);

    config()->set('delivery.pricing.service_fee', 500);

    $orderRes = $this->actingAs($customer)
        ->post(route('orders.store'), [
            'customer_address_id' => $address->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TAX-CHECKOUT-001',
            'payment_receipt' => UploadedFile::fake()->image('payment.png'),
            'voucher_code' => 'DISC2000',
        ])
        ->assertCreated();

    $order = Order::findOrFail($orderRes->json('data.id'));

    // Taxable base = 20000 - 2000 = 18000 -> 5% tax = 900
    // Total = 20000 - 2000 + 2000 (delivery) + 500 (service) + 900 (tax) = 21400
    expect((float) $order->subtotal)->toBe(20000.0)
        ->and((float) $order->discount_amount)->toBe(2000.0)
        ->and((float) $order->delivery_fee)->toBe(2000.0)
        ->and((float) $order->service_fee)->toBe(500.0)
        ->and((float) $order->tax_amount)->toBe(900.0)
        ->and((float) $order->total_amount)->toBe(21400.0)
        ->and((float) $order->commission_amount)->toBe(3000.0); // 15% of 20000 (not taxed!)

    $taxDetail = OrderTaxDetail::where('order_id', $order->id)->firstOrFail();
    expect((float) $taxDetail->rate_percent_snapshot)->toBe(5.0)
        ->and((float) $taxDetail->taxable_base)->toBe(18000.0)
        ->and((float) $taxDetail->tax_amount)->toBe(900.0);

    // Changing tax rule rate later must NOT alter historical order snapshot
    $this->actingAs($admin)->patchJson(route('admin.tax-rules.update', $taxRule), ['rate_percent' => 10.0])->assertOk();
    expect((float) $taxDetail->refresh()->rate_percent_snapshot)->toBe(5.0);

    // Mark payment paid & complete order -> accrues TaxLiability & posts TYPE_TAX_COLLECTED
    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    $this->actingAs($admin)->patchJson(route('admin.payments.status', $payment), ['status' => 'paid'])->assertOk();

    $status = app(OrderStatusService::class);
    $status->transition($order->refresh(), 'accepted', $owner);
    $status->transition($order->refresh(), 'preparing', $owner);
    $status->transition($order->refresh(), 'ready_for_pickup', $owner);
    $status->transition($order->refresh(), 'picked_up', $admin);
    $status->transition($order->refresh(), 'on_the_way', $admin);
    $status->transition($order->refresh(), 'delivered', $admin);
    $status->transition($order->refresh(), 'completed', $admin);

    $liability = TaxLiability::where('order_id', $order->id)->firstOrFail();
    expect((float) $liability->tax_amount)->toBe(900.0)
        ->and($liability->status)->toBe(TaxLiability::STATUS_ACCRUED)
        ->and(FinancialTransaction::where('idempotency_key', 'order:'.$order->id.':tax')->exists())->toBeTrue();

    // Partial refund (50% = 10,700 MMK) reverses 50% of original 900 MMK tax = 450 MMK (not 10%!)
    $refundId = $this->actingAs($admin)
        ->postJson(route('admin.refunds.store', $payment), [
            'amount' => 10700,
            'reason' => 'Partial order refund',
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($admin)
        ->patchJson(route('admin.refunds.process', $refundId), ['status' => Refund::STATUS_PROCESSED])
        ->assertOk();

    expect((float) $taxDetail->refresh()->refunded_tax_amount)->toBe(450.0)
        ->and((float) $liability->refresh()->refunded_amount)->toBe(450.0)
        ->and(FinancialTransaction::where('idempotency_key', 'refund:'.$refundId.':tax_refund')->exists())->toBeTrue();

    // Remit remaining 450 MMK tax liability
    $this->actingAs($admin)
        ->postJson(route('admin.tax.remittances.store'), [
            'tax_liability_ids' => [$liability->id],
            'jurisdiction' => 'MM',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'IRD-TAX-001',
        ])
        ->assertCreated()
        ->assertJsonPath('data.total_amount', '450.00');

    expect($liability->refresh()->status)->toBe(TaxLiability::STATUS_REMITTED)
        ->and(app(FinancialReportingService::class)->trialBalance()['is_balanced'])->toBeTrue();

    // Admin tax summary & restaurant earnings include tax collected
    $this->actingAs($admin)
        ->getJson(route('admin.tax.summary'))
        ->assertOk()
        ->assertJsonPath('data.remitted_total', 450);

    $this->actingAs($owner)
        ->getJson(route('restaurant.earnings'))
        ->assertOk()
        ->assertJsonPath('data.tax_collected', 900);
});
