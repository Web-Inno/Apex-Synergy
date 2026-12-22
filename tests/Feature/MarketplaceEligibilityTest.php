<?php

use App\Models\Advertisement;
use App\Models\AdvertisingPlacement;
use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\Order;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\VerifiedOrderPhone;
use App\Notifications\SubscriptionExpiryNotification;
use App\Services\OrderStatusService;
use App\Services\RestaurantMarketplaceEligibilityService;
use App\Services\Subscription\SubscriptionBenefitService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class, SiteSettingsAndPagesSeeder::class]);
});

function createMarketplaceContext(array $overrides = []): array
{
    $phone = '+959'.random_int(100000000, 999999999);
    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create([
        'role_id' => Role::where('slug', 'customer')->value('id'),
        'phone' => $phone,
        'phone_verified_at' => now(),
    ]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => $overrides['restaurant_name'] ?? 'Eligible Kitchen',
        'slug' => $overrides['restaurant_slug'] ?? 'eligible-kitchen-'.uniqid(),
        'phone' => '09111222333',
        'approval_status' => $overrides['restaurant_approval'] ?? 'approved',
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    $plan = SubscriptionPlan::where('slug', $overrides['plan_slug'] ?? 'pro')->firstOrFail();
    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'status' => $overrides['sub_status'] ?? 'active',
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'starts_at' => $overrides['starts_at'] ?? now()->subDay(),
        'ends_at' => $overrides['ends_at'] ?? now()->addMonth(),
    ]);

    $invoice = SubscriptionInvoice::create([
        'invoice_number' => 'INV-ELIG-'.uniqid(),
        'restaurant_profile_id' => $restaurant->id,
        'restaurant_subscription_id' => $subscription->id,
        'subscription_plan_id' => $plan->id,
        'amount' => $plan->price,
        'status' => $overrides['invoice_status'] ?? SubscriptionInvoice::STATUS_PAID,
        'paid_at' => ($overrides['invoice_status'] ?? SubscriptionInvoice::STATUS_PAID) === SubscriptionInvoice::STATUS_PAID ? now() : null,
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'eligible-branch-'.uniqid(),
        'phone' => '09111222333',
        'address' => 'Yangon',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8050,
        'longitude' => 96.1500,
        'delivery_radius_km' => $overrides['radius_km'] ?? 8.0,
        'approval_status' => $overrides['branch_approval'] ?? 'approved',
        'operating_status' => $overrides['branch_operating'] ?? 'online',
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
        'name' => 'Signature Bowl',
        'slug' => 'signature-bowl-'.uniqid(),
        'base_price' => 8000,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    $address = CustomerAddress::create([
        'user_id' => $customer->id,
        'label' => 'Home',
        'recipient_name' => 'Customer',
        'contact_phone' => $phone,
        'address_line' => 'Yangon',
        'city' => 'Yangon',
        'township' => 'Kamayut',
        'latitude' => 16.8100,
        'longitude' => 96.1520,
        'is_default' => true,
    ]);

    VerifiedOrderPhone::create([
        'user_id' => $customer->id,
        'phone' => $phone,
        'verified_at' => now(),
    ]);

    return compact('admin', 'owner', 'customer', 'restaurant', 'plan', 'subscription', 'invoice', 'branch', 'item', 'address');
}

it('enforces marketplace visibility, checkout, and direct URL protection across subscription states', function () {
    // 1. Approved restaurant with active paid subscription appears in marketplace & nearby & can accept orders
    $ctx = createMarketplaceContext();
    $this->getJson(route('restaurants.index'))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('restaurants.nearby', ['lat' => 16.8100, 'lng' => 96.1520]))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('restaurants.show', $ctx['restaurant']->slug))->assertOk();

    // 2. Pending subscription is hidden
    $ctx['subscription']->update(['status' => 'pending']);
    app(RestaurantMarketplaceEligibilityService::class)->invalidateCache($ctx['restaurant']->id);
    $this->getJson(route('restaurants.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson(route('restaurants.show', $ctx['restaurant']->slug))->assertNotFound();

    // 3. Expired subscription (even if status still 'active' before scheduler runs!) is hidden and blocks direct checkout
    $ctx['subscription']->update(['status' => 'active', 'ends_at' => now()->subMinute()]);
    app(RestaurantMarketplaceEligibilityService::class)->invalidateCache($ctx['restaurant']->id);
    $this->getJson(route('restaurants.index'))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson(route('restaurants.nearby', ['lat' => 16.8100, 'lng' => 96.1520]))->assertOk()->assertJsonCount(0, 'data');

    $cart = Cart::create(['user_id' => $ctx['customer']->id, 'restaurant_branch_id' => $ctx['branch']->id]);
    $cart->items()->create(['menu_item_id' => $ctx['item']->id, 'quantity' => 1, 'unit_price' => 8000]);

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-ELIG-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'This restaurant is currently unavailable. Please choose another restaurant.');

    // 4. Unpaid invoice (even if status = active and future ends_at) cannot appear or receive orders
    $ctx['subscription']->update(['status' => 'active', 'ends_at' => now()->addMonth()]);
    $ctx['invoice']->update(['status' => SubscriptionInvoice::STATUS_PENDING, 'paid_at' => null]);
    app(RestaurantMarketplaceEligibilityService::class)->invalidateCache($ctx['restaurant']->id);
    $this->getJson(route('restaurants.index'))->assertOk()->assertJsonCount(0, 'data');

    // 5. Mark invoice paid -> eligible again, and cart checkout succeeds inside delivery area
    $ctx['invoice']->update(['status' => SubscriptionInvoice::STATUS_PAID, 'paid_at' => now()]);
    app(RestaurantMarketplaceEligibilityService::class)->invalidateCache($ctx['restaurant']->id);
    $this->getJson(route('restaurants.index'))->assertOk()->assertJsonCount(1, 'data');

    $orderRes = $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $ctx['address']->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-ELIG-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertCreated();

    $order = Order::findOrFail($orderRes->json('data.id'));

    // 6. Outside delivery area fails checkout
    $farAddress = CustomerAddress::create([
        'user_id' => $ctx['customer']->id,
        'label' => 'Far',
        'recipient_name' => 'Customer',
        'contact_phone' => '+959111222333',
        'address_line' => 'Far Away',
        'city' => 'Yangon',
        'latitude' => 17.1000,
        'longitude' => 96.5000,
    ]);
    $cart2 = Cart::create(['user_id' => $ctx['customer']->id, 'restaurant_branch_id' => $ctx['branch']->id]);
    $cart2->items()->create(['menu_item_id' => $ctx['item']->id, 'quantity' => 1, 'unit_price' => 8000]);

    $this->actingAs($ctx['customer'])
        ->postJson(route('orders.store'), [
            'customer_address_id' => $farAddress->id,
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-ELIG-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertStatus(422);

    // 7. Existing order remains accessible and completable even after subscription expires!
    $ctx['subscription']->update(['status' => 'expired', 'ends_at' => now()->subMinute()]);
    app(RestaurantMarketplaceEligibilityService::class)->invalidateCache($ctx['restaurant']->id);

    $this->actingAs($ctx['customer'])->getJson(route('orders.show', $order))->assertOk();
    app(OrderStatusService::class)->transition($order, 'accepted', $ctx['owner']);
    expect($order->refresh()->order_status)->toBe('accepted');
});

it('handles expiry scheduler, deduplicated notifications, promotional pausing, renewal, and feature entitlements', function () {
    Notification::fake();

    // Starter (basic) vs Pro (premium) feature entitlements
    $starterCtx = createMarketplaceContext(['plan_slug' => 'starter']);
    $benefits = app(SubscriptionBenefitService::class);
    expect($benefits->canViewAdvancedReports($starterCtx['restaurant']))->toBeFalse()
        ->and($benefits->canCreatePromotion($starterCtx['restaurant']))->toBeFalse();

    $proCtx = createMarketplaceContext(['plan_slug' => 'pro', 'ends_at' => now()->addDays(2)]);
    expect($benefits->canViewAdvancedReports($proCtx['restaurant']))->toBeTrue()
        ->and($benefits->canCreatePromotion($proCtx['restaurant']))->toBeTrue();

    // Active paid ad on Pro restaurant
    $placement = AdvertisingPlacement::create(['name' => 'Offers', 'code' => 'offers_page', 'max_concurrent_ads' => 5, 'display_order' => 1, 'is_active' => true]);
    $ad = Advertisement::create([
        'name' => 'Pro Ad',
        'advertiser_type' => 'restaurant',
        'restaurant_profile_id' => $proCtx['restaurant']->id,
        'advertising_placement_id' => $placement->id,
        'ad_type' => 'offers_page',
        'is_house_ad' => false,
        'title' => 'Pro Promo',
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDays(5),
        'price_snapshot' => 15000,
        'payment_status' => Advertisement::PAYMENT_PAID,
        'approval_status' => Advertisement::APPROVAL_APPROVED,
        'publication_status' => Advertisement::PUB_ACTIVE,
    ]);

    // Scheduler sends 3_days reminder once (deduplicated)
    $this->artisan('subscriptions:sync-expiry')->assertSuccessful();
    $this->artisan('subscriptions:sync-expiry')->assertSuccessful();
    Notification::assertSentToTimes($proCtx['owner'], SubscriptionExpiryNotification::class, 1);

    // Expire Pro subscription -> scheduler marks expired, pauses active ads, invalidates cache, sends expired notification
    $proCtx['subscription']->update(['ends_at' => now()->subMinute()]);
    $this->artisan('subscriptions:sync-expiry')->assertSuccessful();

    expect($proCtx['subscription']->refresh()->status)->toBe('expired')
        ->and($ad->refresh()->publication_status)->toBe(Advertisement::PUB_PAUSED)
        ->and(app(RestaurantMarketplaceEligibilityService::class)->canAppearInMarketplace($proCtx['restaurant']))->toBeFalse();

    // Restaurant dashboard shows eligibility & failure reason; unauthorized user cannot activate
    $this->actingAs($proCtx['owner'])
        ->getJson(route('restaurant.subscriptions.index'))
        ->assertOk()
        ->assertJsonPath('eligibility.marketplace_eligible', false);

    $this->actingAs($proCtx['customer'])
        ->patchJson(route('admin.subscriptions.status', $proCtx['subscription']), ['status' => 'active'])
        ->assertForbidden();

    // Renew & admin activates -> eligible again!
    $newSubId = $this->actingAs($proCtx['owner'])
        ->postJson(route('restaurant.subscriptions.store'), ['subscription_plan_id' => $proCtx['plan']->id])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($proCtx['admin'])
        ->patchJson(route('admin.subscriptions.status', $newSubId), [
            'status' => 'active',
            'payment_method' => 'kbzpay',
            'payment_transaction_id' => 'TXN-ELIG-001',
            'payment_receipt' => \Illuminate\Http\UploadedFile::fake()->image('receipt.png'),
            'payment_reference' => 'KBZ-REN-001',
        ])
        ->assertOk();

    expect(app(RestaurantMarketplaceEligibilityService::class)->canAppearInMarketplace($proCtx['restaurant']->refresh()))->toBeTrue();

    // Admin eligibility overview endpoint works
    $this->actingAs($proCtx['admin'])
        ->getJson(route('admin.subscriptions.eligibility'))
        ->assertOk()
        ->assertJsonStructure(['data' => ['expiring_soon', 'expired', 'restaurant_eligibility']]);
});
