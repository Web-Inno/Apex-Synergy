<?php

use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\FinancialTransaction;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\PromotionalCampaign;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\Sponsorship;
use App\Models\SponsorshipContribution;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\VerifiedOrderPhone;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\Finance\FinancialReportingService;
use App\Services\OrderStatusService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class, SiteSettingsAndPagesSeeder::class]);
});

it('applies campaign shared-funded voucher at checkout, reserves budget, and settles balanced ledger entries on completion', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);
    $customer = User::factory()->create([
        'role_id' => $customerRole->id,
        'phone' => '+959111222333',
        'phone_verified_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Thingyan Kitchen',
        'slug' => 'thingyan-kitchen',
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
        'name' => 'Yangon Central',
        'slug' => 'thingyan-yangon',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.8409,
        'longitude' => 96.1735,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'is_online' => true,
        'delivery_radius_km' => 10,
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
        'name' => 'Thingyan Combo',
        'slug' => 'thingyan-combo',
        'base_price' => 20000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    // Campaign + Sponsor funding + Shared Voucher (50% Rest, 25% Platform, 25% Sponsor)
    $campaignRes = $this->actingAs($admin)
        ->postJson(route('admin.growth.campaigns.store'), [
            'name' => 'Thingyan Food Festival',
            'code' => 'THINGYAN26',
            'campaign_type' => 'thingyan_promotion',
            'budget' => 100000,
            'funding_source' => 'shared',
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addDays(10)->toDateTimeString(),
        ])
        ->assertCreated();

    $campaign = PromotionalCampaign::findOrFail($campaignRes->json('data.id'));

    $this->actingAs($admin)
        ->postJson(route('admin.growth.campaigns.participants.store', $campaign), [
            'restaurant_profile_id' => $restaurant->id,
            'status' => 'accepted',
        ])
        ->assertCreated();

    $sponsorship = Sponsorship::create([
        'reference' => 'SPN-THG-001',
        'sponsor_type' => 'restaurant',
        'restaurant_profile_id' => $restaurant->id,
        'promotional_campaign_id' => $campaign->id,
        'title' => 'Thingyan Wallet Sponsor',
        'agreed_contribution' => 50000,
        'restricted_funding_amount' => 50000,
        'payment_status' => 'paid',
        'approval_status' => 'approved',
        'status' => Sponsorship::STATUS_ACTIVE,
    ]);

    $contribution = SponsorshipContribution::create([
        'sponsorship_id' => $sponsorship->id,
        'promotional_campaign_id' => $campaign->id,
        'purpose' => 'customer_discounts',
        'committed_amount' => 50000,
        'received_amount' => 50000,
        'status' => SponsorshipContribution::STATUS_RECEIVED,
    ]);

    $voucher = Voucher::create([
        'code' => 'THG4000',
        'name' => 'Thingyan 4000 Off',
        'discount_type' => 'fixed',
        'discount_value' => 4000,
        'minimum_order_amount' => 10000,
        'usage_limit' => 50,
        'per_user_limit' => 1,
        'funded_by' => 'platform',
        'sponsorship_contribution_id' => $contribution->id,
        'commission_base_mode' => 'before_discount',
        'starts_at' => now()->subHour(),
        'expires_at' => now()->addDays(5),
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.growth.campaigns.vouchers.attach', $campaign), [
            'voucher_id' => $voucher->id,
            'funding_mode' => 'shared',
            'restaurant_share_pct' => 50,
            'platform_share_pct' => 25,
            'sponsor_share_pct' => 25,
        ])
        ->assertOk();

    $this->actingAs($admin)
        ->patchJson(route('admin.growth.campaigns.review', $campaign), ['action' => 'approve'])
        ->assertOk();
    $this->actingAs($admin)
        ->patchJson(route('admin.growth.campaigns.review', $campaign), ['action' => 'activate'])
        ->assertOk();

    // Customer cart + verified phone + address
    $address = CustomerAddress::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'recipient_name' => 'Aung Aung',
        'contact_phone' => '+959111222333',
        'address_line' => 'Yangon',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.845,
        'longitude' => 96.175,
        'is_default' => true,
    ]);

    VerifiedOrderPhone::create([
        'user_id' => $customer->id,
        'phone' => '+959111222333',
        'verified_at' => now(),
    ]);

    $cart = Cart::create([
        'user_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
    ]);
    $cart->items()->create([
        'menu_item_id' => $item->id,
        'quantity' => 1,
        'unit_price' => 20000,
    ]);

    $orderRes = $this->actingAs($customer)
        ->postJson(route('orders.store'), [
            'customer_address_id' => $address->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-CAMP-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
            'voucher_code' => 'thg4000',
        ]);

    expect($orderRes->status())->toBe(201, $orderRes->getContent());

    $order = Order::findOrFail($orderRes->json('data.id'));
    expect((float) $order->subtotal)->toBe(20000.0)
        ->and((float) $order->discount_amount)->toBe(4000.0)
        ->and((float) $order->commission_amount)->toBe(3000.0)
        ->and((float) $order->restaurant_earning)->toBe(15000.0) // 20000 - 2000 (rest share) - 3000 (commission)
        ->and($order->promotional_campaign_id)->toBe($campaign->id)
        ->and($order->discount_funding_snapshot['sponsor_funded'])->toBe(1000);

    $usage = VoucherUsage::where('order_id', $order->id)->firstOrFail();
    expect($usage->status)->toBe('reserved')
        ->and((float) $campaign->refresh()->reserved_budget)->toBe(2000.0)
        ->and((float) $contribution->refresh()->reserved_amount)->toBe(1000.0);

    // Complete order -> consumes reserved budgets & posts balanced discount ledger entries
    $statusService = app(OrderStatusService::class);
    $statusService->transition($order, 'accepted', $owner);
    $statusService->transition($order->refresh(), 'preparing', $owner);
    $statusService->transition($order->refresh(), 'ready_for_pickup', $owner);
    $statusService->transition($order->refresh(), 'picked_up', $admin);
    $statusService->transition($order->refresh(), 'on_the_way', $admin);
    $statusService->transition($order->refresh(), 'delivered', $admin);
    $statusService->transition($order->refresh(), 'completed', $admin);

    expect($usage->refresh()->status)->toBe('redeemed')
        ->and((float) $campaign->refresh()->consumed_budget)->toBe(2000.0)
        ->and((float) $contribution->refresh()->consumed_amount)->toBe(1000.0)
        ->and(FinancialTransaction::where('idempotency_key', 'order:'.$order->id.':platform_discount')->exists())->toBeTrue()
        ->and(FinancialTransaction::where('idempotency_key', 'order:'.$order->id.':sponsor_discount')->exists())->toBeTrue()
        ->and(app(FinancialReportingService::class)->trialBalance()['is_balanced'])->toBeTrue();
});
