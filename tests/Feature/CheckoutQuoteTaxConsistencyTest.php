<?php

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CustomerAddress;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\TaxRule;
use App\Models\TaxRuleScope;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedCheckoutTaxQuoteFixture(): array
{
    test()->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class, SiteSettingsAndPagesSeeder::class]);

    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Tax Quote Kitchen',
        'slug' => 'tax-quote-kitchen',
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
        'name' => 'Main Branch',
        'slug' => 'tax-quote-main',
        'phone' => '09111222334',
        'address' => 'Yangon',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'delivery_radius_km' => 10,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Mains',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Mohinga',
        'slug' => 'mohinga-tax-quote',
        'base_price' => 10000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    $address = CustomerAddress::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'recipient_name' => 'Su Su',
        'contact_phone' => '+959111222333',
        'phone_verified_at' => now(),
        'address_line' => 'Bahan, Yangon',
        'city' => 'Yangon',
        'latitude' => 16.8050000,
        'longitude' => 96.1550000,
        'is_default' => true,
    ]);

    $cart = Cart::create([
        'user_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
    ]);

    CartItem::create([
        'cart_id' => $cart->id,
        'menu_item_id' => $item->id,
        'quantity' => 2,
    ]);

    return compact('owner', 'customer', 'restaurant', 'branch', 'address', 'cart');
}

it('returns zero tax when no eligible rule applies and matches quote to order creation', function () {
    $ctx = seedCheckoutTaxQuoteFixture();
    config()->set('delivery.pricing.service_fee', 500);

    // Inactive rule must be ignored
    $inactiveRule = TaxRule::create([
        'name' => 'Inactive 5%',
        'code' => 'INACTIVE_5',
        'tax_type' => 'commercial_tax',
        'rate_percent' => 5.0,
        'jurisdiction' => 'MM',
        'is_inclusive' => false,
        'collection_responsibility' => 'platform',
        'is_active' => false,
        'priority' => 1,
    ]);
    TaxRuleScope::create([
        'tax_rule_id' => $inactiveRule->id,
        'transaction_type' => TaxRuleScope::TX_FOOD_SALES,
        'is_taxable' => true,
        'taxable_base_mode' => 'after_discount',
    ]);

    $quoteRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.quote-preview'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'mmqr',
            // Attempt client-side tampering
            'subtotal' => 1,
            'delivery_fee' => 0,
            'service_fee' => 0,
            'tax_amount' => 9999,
            'total_amount' => 1,
        ])
        ->assertOk();

    $quote = $quoteRes->json('data');
    expect((float) $quote['subtotal'])->toBe(20000.0)
        ->and((float) $quote['service_fee'])->toBe(500.0)
        ->and((float) $quote['tax_amount'])->toBe(0.0)
        ->and($quote['tax_details'])->toBe([])
        ->and((float) $quote['total_amount'])->toBe(round(20000 + (float) $quote['delivery_fee'] + 500, 2));

    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'mmqr',
            'expected_total_amount' => $quote['total_amount'],
            'total_amount' => 1,
            'tax_amount' => 9999,
        ])
        ->assertCreated();

    expect((float) $orderRes->json('data.total_amount'))->toBe((float) $quote['total_amount'])
        ->and((float) $orderRes->json('data.tax_amount'))->toBe(0.0)
        ->and((float) $orderRes->json('data.service_fee'))->toBe(500.0);
});

it('matches exclusive tax and voucher interaction between quote preview and order creation', function () {
    $ctx = seedCheckoutTaxQuoteFixture();
    config()->set('delivery.pricing.service_fee', 500);

    $rule = TaxRule::create([
        'name' => 'Commercial Tax 5%',
        'code' => 'MM_CT_QUOTE_5',
        'tax_type' => 'commercial_tax',
        'rate_percent' => 5.0,
        'jurisdiction' => 'MM',
        'is_inclusive' => false,
        'collection_responsibility' => 'platform',
        'is_active' => true,
        'priority' => 1,
    ]);
    TaxRuleScope::create([
        'tax_rule_id' => $rule->id,
        'transaction_type' => TaxRuleScope::TX_FOOD_SALES,
        'is_taxable' => true,
        'taxable_base_mode' => 'after_discount',
    ]);

    Voucher::create([
        'code' => 'SAVE2000',
        'name' => '2000 Off',
        'discount_type' => 'fixed',
        'discount_value' => 2000,
        'minimum_order_amount' => 5000,
        'funded_by' => 'platform',
        'platform_share_pct' => 100,
        'is_active' => true,
        'starts_at' => now()->subDay(),
        'expires_at' => now()->addDay(),
    ]);

    $quoteRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.quote-preview'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'mmqr',
            'voucher_code' => 'SAVE2000',
        ])
        ->assertOk();

    $quote = $quoteRes->json('data');
    // (20000 - 2000) * 5% = 900
    $expectedTotal = round(20000 - 2000 + (float) $quote['delivery_fee'] + 500 + 900, 2);

    expect((float) $quote['discount_amount'])->toBe(2000.0)
        ->and((float) $quote['tax_amount'])->toBe(900.0)
        ->and((float) $quote['exclusive_tax_amount'])->toBe(900.0)
        ->and(count($quote['tax_details']))->toBe(1)
        ->and((float) $quote['total_amount'])->toBe($expectedTotal);

    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'mmqr',
            'voucher_code' => 'SAVE2000',
            'expected_total_amount' => $quote['total_amount'],
        ])
        ->assertCreated();

    expect((float) $orderRes->json('data.total_amount'))->toBe($expectedTotal)
        ->and((float) $orderRes->json('data.tax_amount'))->toBe(900.0)
        ->and((float) $orderRes->json('data.discount_amount'))->toBe(2000.0);
});

it('does not add inclusive tax twice in quote preview or order creation', function () {
    $ctx = seedCheckoutTaxQuoteFixture();
    config()->set('delivery.pricing.service_fee', 0);

    $rule = TaxRule::create([
        'name' => 'Inclusive VAT 5%',
        'code' => 'MM_VAT_INC_5',
        'tax_type' => 'vat',
        'rate_percent' => 5.0,
        'jurisdiction' => 'MM',
        'is_inclusive' => true,
        'collection_responsibility' => 'platform',
        'is_active' => true,
        'priority' => 1,
    ]);
    TaxRuleScope::create([
        'tax_rule_id' => $rule->id,
        'transaction_type' => TaxRuleScope::TX_FOOD_SALES,
        'is_taxable' => true,
        'taxable_base_mode' => 'after_discount',
    ]);

    $quote = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.quote-preview'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertOk()
        ->json('data');

    $expectedTotal = round(20000 + (float) $quote['delivery_fee'], 2);
    expect((float) $quote['tax_amount'])->toBeGreaterThan(0)
        ->and((float) $quote['exclusive_tax_amount'])->toBe(0.0)
        ->and((float) $quote['total_amount'])->toBe($expectedTotal);

    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'cash_on_delivery',
            'expected_total_amount' => $quote['total_amount'],
        ])
        ->assertCreated();

    expect((float) $orderRes->json('data.total_amount'))->toBe($expectedTotal);
});

it('rejects submission with 409 and returns updated quote when server total changes before placement', function () {
    $ctx = seedCheckoutTaxQuoteFixture();
    config()->set('delivery.pricing.service_fee', 500);

    $initialQuote = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.quote-preview'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'mmqr',
        ])
        ->assertOk()
        ->json('data');

    // A tax rule becomes active after quote preview was fetched
    $rule = TaxRule::create([
        'name' => 'Commercial Tax 5%',
        'code' => 'MM_CT_CHANGED_5',
        'tax_type' => 'commercial_tax',
        'rate_percent' => 5.0,
        'jurisdiction' => 'MM',
        'is_inclusive' => false,
        'collection_responsibility' => 'platform',
        'is_active' => true,
        'priority' => 1,
    ]);
    TaxRuleScope::create([
        'tax_rule_id' => $rule->id,
        'transaction_type' => TaxRuleScope::TX_FOOD_SALES,
        'is_taxable' => true,
        'taxable_base_mode' => 'after_discount',
    ]);

    $conflictRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'mmqr',
            'expected_total_amount' => $initialQuote['total_amount'],
        ])
        ->assertStatus(409)
        ->assertJsonPath('total_changed', true);

    $updatedQuote = $conflictRes->json('quote');
    expect((float) $updatedQuote['tax_amount'])->toBe(1000.0)
        ->and((float) $updatedQuote['total_amount'])->toBe(round((float) $initialQuote['total_amount'] + 1000.0, 2));
});

it('renders checkout summary with server quote preview, service fee, tax breakdown, and expected total guard', function () {
    $ctx = seedCheckoutTaxQuoteFixture();

    $this->actingAs($ctx['customer'])
        ->get(route('customer.orders.create'))
        ->assertOk()
        ->assertSee('quote-preview', false)
        ->assertSee('Total Payable', false)
        ->assertSee('tax_details', false)
        ->assertSee('expected_total_amount', false);
});
