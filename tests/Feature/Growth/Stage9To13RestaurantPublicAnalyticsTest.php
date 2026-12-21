<?php

use App\Models\Advertisement;
use App\Models\AdvertisingPackage;
use App\Models\AdvertisingPlacement;
use App\Models\PromotionalCampaign;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\GrowthDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SubscriptionPlanSeeder::class, GrowthDemoSeeder::class]);
});

it('supports restaurant growth workflows, public offers/campaigns, impression/click tracking, and scheduled sync', function () {
    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $ownerRole = Role::where('slug', 'restaurant')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $owner = User::factory()->create(['role_id' => $ownerRole->id]);
    $otherOwner = User::factory()->create(['role_id' => $ownerRole->id]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Growth Bistro',
        'slug' => 'growth-bistro',
        'phone' => '09111222333',
        'approval_status' => 'approved',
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

    RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main',
        'slug' => 'growth-bistro-main',
        'phone' => '09111222333',
        'address' => 'Yangon',
        'latitude' => 16.805,
        'longitude' => 96.150,
        'approval_status' => 'approved',
        'operating_status' => 'online',
        'location_verification_status' => 'verified',
    ]);

    RestaurantProfile::create([
        'user_id' => $otherOwner->id,
        'name' => 'Other Kitchen',
        'slug' => 'other-kitchen',
        'phone' => '09111222444',
        'approval_status' => 'approved',
    ]);

    // 1. Restaurant views own Business Growth overview & submits ad + proposal
    $this->actingAs($owner)
        ->getJson(route('restaurant.growth.overview'))
        ->assertOk()
        ->assertJsonStructure(['data' => ['advertising_packages', 'advertising_placements', 'advertisements', 'sponsorship_packages']]);

    $package = AdvertisingPackage::where('slug', 'homepage-banner-7d')->firstOrFail();
    $placement = AdvertisingPlacement::where('code', 'homepage_hero')->firstOrFail();

    $adId = $this->actingAs($owner)
        ->postJson(route('restaurant.growth.advertisements.store'), [
            'name' => 'Growth Bistro Hero',
            'advertising_package_id' => $package->id,
            'advertising_placement_id' => $placement->id,
            'ad_type' => 'homepage_banner',
            'title' => 'Lunch Specials',
            'starts_at' => now()->subMinute()->toDateTimeString(),
            'ends_at' => now()->addDays(7)->toDateTimeString(),
        ])
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($owner)
        ->postJson(route('restaurant.growth.collaboration-proposals.store'), [
            'title' => 'Weekend Combo Collaboration',
            'collaboration_type' => 'joint_promotional_campaign',
            'description' => 'Joint weekend discount campaign',
            'proposed_budget' => 50000,
        ])
        ->assertCreated();

    // Other restaurant cannot see first restaurant's ad in its overview
    $this->actingAs($otherOwner)
        ->getJson(route('restaurant.growth.overview'))
        ->assertOk()
        ->assertJsonCount(0, 'data.advertisements');

    // Approve & pay ad so it becomes active on public offers
    $ad = Advertisement::findOrFail($adId);
    $this->actingAs($admin)->patchJson(route('admin.growth.advertisements.review', $ad), ['action' => 'approve'])->assertOk();
    $this->actingAs($admin)->patchJson(route('admin.growth.advertisement-invoices.pay', $ad->invoice), ['payment_method' => 'kbzpay'])->assertOk();

    // 2. Public offers & campaign pages
    $this->getJson(route('offers.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data.campaigns')
        ->assertJsonCount(1, 'data.advertisements');

    $campaign = PromotionalCampaign::where('code', 'THINGYAN-FEST-DEMO')->firstOrFail();
    $this->getJson(route('campaigns.show', $campaign->code))
        ->assertOk()
        ->assertJsonPath('data.code', 'THINGYAN-FEST-DEMO');

    // 3. Impression & click tracking (excludes admin previews, deduplicates repeat hits)
    $this->actingAs($admin)
        ->postJson(route('ads.track', $ad), ['event_type' => 'impression'])
        ->assertOk()
        ->assertJsonPath('recorded', false);

    auth()->logout();

    $this->postJson(route('ads.track', $ad), ['event_type' => 'impression'])
        ->assertOk()
        ->assertJsonPath('recorded', true);

    $this->postJson(route('ads.track', $ad), ['event_type' => 'click'])
        ->assertOk()
        ->assertJsonPath('recorded', true);

    // 4. Admin analytics calculates CTR safely
    $this->actingAs($admin)
        ->getJson(route('admin.growth.analytics'))
        ->assertOk()
        ->assertJsonPath('data.advertisements.impressions', 1)
        ->assertJsonPath('data.advertisements.clicks', 1)
        ->assertJsonPath('data.advertisements.ctr_pct', 100);

    // 5. Scheduled command runs cleanly
    $this->artisan('growth:sync-schedules')->assertSuccessful();
});
