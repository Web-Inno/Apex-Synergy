<?php

use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\Payment;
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
use App\Services\Campaigns\VoucherLifecycleService;
use App\Services\OrderStatusService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class, SiteSettingsAndPagesSeeder::class]);
});

function setupVoucherLifecycleOrderContext(): array
{
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => '+959'.random_int(100000000, 999999999),
        'phone_verified_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Voucher Test Kitchen',
        'slug' => 'voucher-test-'.uniqid(),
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
        'slug' => 'voucher-branch-'.uniqid(),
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
        'name' => 'Rice Bowl',
        'slug' => 'rice-bowl-'.uniqid(),
        'base_price' => 20000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    $campaign = PromotionalCampaign::create([
        'name' => 'Lifecycle Campaign',
        'code' => 'LIFE'.random_int(100, 999),
        'campaign_type' => 'seasonal',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDays(7),
        'budget' => 50000,
        'funding_source' => 'shared',
        'status' => PromotionalCampaign::STATUS_ACTIVE,
    ]);

    $sponsorship = Sponsorship::create([
        'reference' => 'SPN-LC-'.uniqid(),
        'sponsor_type' => 'restaurant',
        'restaurant_profile_id' => $restaurant->id,
        'promotional_campaign_id' => $campaign->id,
        'title' => 'Sponsor',
        'agreed_contribution' => 20000,
        'restricted_funding_amount' => 20000,
        'payment_status' => 'paid',
        'approval_status' => 'approved',
        'status' => Sponsorship::STATUS_ACTIVE,
    ]);

    $contribution = SponsorshipContribution::create([
        'sponsorship_id' => $sponsorship->id,
        'promotional_campaign_id' => $campaign->id,
        'purpose' => 'customer_discounts',
        'committed_amount' => 20000,
        'received_amount' => 20000,
        'status' => SponsorshipContribution::STATUS_RECEIVED,
    ]);

    $voucher = Voucher::create([
        'promotional_campaign_id' => $campaign->id,
        'sponsorship_contribution_id' => $contribution->id,
        'code' => 'SAVE4000',
        'name' => '4000 Off',
        'discount_type' => 'fixed',
        'discount_value' => 4000,
        'minimum_order_amount' => 10000,
        'usage_limit' => 1,
        'per_user_limit' => 1,
        'funded_by' => 'platform',
        'restaurant_share_pct' => 0,
        'platform_share_pct' => 50,
        'sponsor_share_pct' => 50,
        'starts_at' => now()->subHour(),
        'expires_at' => now()->addDays(5),
        'is_active' => true,
    ]);

    $address = CustomerAddress::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'recipient_name' => 'Tester',
        'contact_phone' => $customer->phone,
        'address_line' => 'Yangon',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8100,
        'longitude' => 96.1520,
        'is_default' => true,
    ]);

    VerifiedOrderPhone::create(['user_id' => $customer->id, 'phone' => $customer->phone, 'verified_at' => now()]);

    return compact('admin', 'owner', 'customer', 'restaurant', 'branch', 'item', 'campaign', 'contribution', 'voucher', 'address');
}

it('releases reserved voucher usage, campaign budget, and sponsor funding on cancellation idempotently', function () {
    $ctx = setupVoucherLifecycleOrderContext();

    // Preview endpoint calculates discount
    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.voucher-preview'), [
            'voucher_code' => 'save4000',
            'restaurant_branch_id' => $ctx['branch']->id,
            'subtotal' => 20000,
            'delivery_fee' => 2000,
        ])
        ->assertOk()
        ->assertJsonPath('data.discount_amount', 4000);

    $cart = Cart::create(['user_id' => $ctx['customer']->id, 'restaurant_branch_id' => $ctx['branch']->id]);
    $cart->items()->create(['menu_item_id' => $ctx['item']->id, 'quantity' => 1, 'unit_price' => 20000]);

    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-VOUCH-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
            'voucher_code' => 'SAVE4000',
        ])
        ->assertCreated();

    $order = Order::findOrFail($orderRes->json('data.id'));

    expect((float) $ctx['campaign']->refresh()->reserved_budget)->toBe(4000.0)
        ->and((float) $ctx['contribution']->refresh()->reserved_amount)->toBe(2000.0);

    // Cancel order -> releases reservation & restores global/user usage limit + campaign & sponsor funding
    app(OrderStatusService::class)->transition($order, 'cancelled', $ctx['customer'], 'Changed mind');

    $usage = VoucherUsage::where('order_id', $order->id)->firstOrFail();
    expect($usage->status)->toBe(VoucherUsage::STATUS_RELEASED)
        ->and($usage->released_at)->not->toBeNull()
        ->and((float) $ctx['campaign']->refresh()->reserved_budget)->toBe(0.0)
        ->and((float) $ctx['contribution']->refresh()->reserved_amount)->toBe(0.0);

    // Repeated release call is idempotent and does not make budgets negative
    app(VoucherLifecycleService::class)->releaseForOrder($order, 'Duplicate release', $ctx['admin']->id);
    expect((float) $ctx['campaign']->refresh()->reserved_budget)->toBe(0.0)
        ->and((float) $ctx['contribution']->refresh()->reserved_amount)->toBe(0.0);

    // Released usage no longer consumes limit -> customer can place a new order with SAVE4000
    $cart2 = Cart::create(['user_id' => $ctx['customer']->id, 'restaurant_branch_id' => $ctx['branch']->id]);
    $cart2->items()->create(['menu_item_id' => $ctx['item']->id, 'quantity' => 1, 'unit_price' => 20000]);

    $order2Res = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-VOUCH-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
            'voucher_code' => 'SAVE4000',
        ])
        ->assertCreated();

    $order2 = Order::findOrFail($order2Res->json('data.id'));

    // Complete order2 -> redeems voucher; redeemed usage CANNOT be released via ordinary cancellation
    $status = app(OrderStatusService::class);
    $status->transition($order2, 'accepted', $ctx['owner']);
    $status->transition($order2->refresh(), 'preparing', $ctx['owner']);
    $status->transition($order2->refresh(), 'ready_for_pickup', $ctx['owner']);
    $status->transition($order2->refresh(), 'picked_up', $ctx['admin']);
    $status->transition($order2->refresh(), 'on_the_way', $ctx['admin']);
    $status->transition($order2->refresh(), 'delivered', $ctx['admin']);
    $status->transition($order2->refresh(), 'completed', $ctx['admin']);

    $usage2 = VoucherUsage::where('order_id', $order2->id)->firstOrFail();
    expect($usage2->status)->toBe(VoucherUsage::STATUS_REDEEMED)
        ->and($usage2->redeemed_at)->not->toBeNull();

    expect(fn () => app(VoucherLifecycleService::class)->releaseForOrder($order2, 'Invalid release'))
        ->toThrow(LogicException::class);

    // Admin voucher index supports pagination, filters & analytics
    $this->actingAs($ctx['admin'])
        ->getJson(route('admin.vouchers.index', ['q' => 'SAVE4000']))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('analytics.redeemed_usages', 1)
        ->assertJsonPath('analytics.released_usages', 1);
});

it('expires abandoned unpaid orders and releases voucher reservations while protecting paid orders', function () {
    $ctx = setupVoucherLifecycleOrderContext();

    $cart = Cart::create(['user_id' => $ctx['customer']->id, 'restaurant_branch_id' => $ctx['branch']->id]);
    $cart->items()->create(['menu_item_id' => $ctx['item']->id, 'quantity' => 1, 'unit_price' => 20000]);

    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-VOUCH-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
            'voucher_code' => 'SAVE4000',
        ])
        ->assertCreated();

    $order = Order::findOrFail($orderRes->json('data.id'));

    // Backdate placed_at past 15-minute timeout
    $order->forceFill(['placed_at' => now()->subMinutes(20)])->save();

    $this->artisan('orders:expire-abandoned')->assertSuccessful();

    expect($order->refresh()->order_status)->toBe('cancelled')
        ->and(VoucherUsage::where('order_id', $order->id)->firstOrFail()->status)->toBe(VoucherUsage::STATUS_RELEASED)
        ->and((float) $ctx['campaign']->refresh()->reserved_budget)->toBe(0.0);

    // Paid pending order is NOT expired
    $cart2 = Cart::create(['user_id' => $ctx['customer']->id, 'restaurant_branch_id' => $ctx['branch']->id]);
    $cart2->items()->create(['menu_item_id' => $ctx['item']->id, 'quantity' => 1, 'unit_price' => 20000]);
    $paidOrder = Order::findOrFail(
        $this->actingAs($ctx['customer'])
            ->postJson(route('orders.store'), [
                'customer_address_id' => $ctx['address']->id,
                'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-VOUCH-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
            ])
            ->assertCreated()
            ->json('data.id')
    );

    Payment::where('order_id', $paidOrder->id)->update(['status' => 'paid', 'paid_at' => now()]);
    $paidOrder->forceFill(['placed_at' => now()->subMinutes(30)])->save();

    $this->artisan('orders:expire-abandoned')->assertSuccessful();
    expect($paidOrder->refresh()->order_status)->toBe('pending');
});
