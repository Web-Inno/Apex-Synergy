<?php

use App\Models\BranchMenuItem;
use App\Models\DeliveryPartnerProfile;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MerchantPolicyAcceptance;
use App\Models\PublicPage;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SiteSettingsAndPagesSeeder;
use Database\Seeders\SubscriptionPlanSeeder;

function enableMenuPublication(RestaurantProfile $restaurant): void
{
    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

    $plan = SubscriptionPlan::where('slug', 'growth')->firstOrFail();
    RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();
    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $restaurant->user_id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);
}

test('public restaurant detail and branch menu apply overrides and hide sensitive fields', function () {
    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Golden Bowl',
        'slug' => 'golden-bowl',
        'phone' => '09500111222',
        'nrc_number' => '12/LaMaNa(N)123456',
        'business_document' => 'documents/secret.pdf',
        'approval_status' => 'approved',
    ]);
    enableMenuPublication($restaurant);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Downtown Branch',
        'slug' => 'golden-bowl-downtown',
        'phone' => '09500111223',
        'address' => 'Downtown Yangon',
        'latitude' => 16.7740000,
        'longitude' => 96.1580000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Noodles',
    ]);

    $item = MenuItem::create([
        'restaurant_profile_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => 'Shan Noodles',
        'base_price' => 4500.00,
        'is_available' => true,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    BranchMenuItem::create([
        'restaurant_branch_id' => $branch->id,
        'menu_item_id' => $item->id,
        'is_available' => false,
        'price_override' => 5200.00,
    ]);

    $detail = $this->getJson(route('restaurants.show', 'golden-bowl'))
        ->assertOk()
        ->assertJsonPath('data.slug', 'golden-bowl')
        ->assertJsonCount(1, 'data.branches');

    expect($detail->json('data'))->not->toHaveKey('nrc_number')
        ->and($detail->json('data'))->not->toHaveKey('business_document');

    $menu = $this->getJson(route('branches.menu', 'golden-bowl-downtown'))
        ->assertOk()
        ->assertJsonPath('branch.slug', 'golden-bowl-downtown')
        ->assertJsonPath('categories.0.items.0.base_price', 4500)
        ->assertJsonPath('categories.0.items.0.effective_price', 5200)
        ->assertJsonPath('categories.0.items.0.is_available', false);

    expect($menu->json('restaurant'))->not->toHaveKey('nrc_number');

    // Pending restaurant is hidden
    $pendingOwner = User::factory()->create();
    RestaurantProfile::create([
        'user_id' => $pendingOwner->id,
        'name' => 'Pending Kitchen',
        'slug' => 'pending-kitchen',
        'phone' => '09500111999',
        'approval_status' => 'pending',
    ]);

    $this->getJson(route('restaurants.show', 'pending-kitchen'))->assertNotFound();
});

test('restaurant menu crud is scoped to owner and prevents cross-tenant modification', function () {
    $this->seed(RolePermissionSeeder::class);
    $role = Role::where('slug', 'restaurant')->firstOrFail();

    $ownerA = User::factory()->create(['role_id' => $role->id]);
    $profileA = RestaurantProfile::create([
        'user_id' => $ownerA->id,
        'name' => 'Kitchen A',
        'slug' => 'kitchen-a',
        'phone' => '09111000111',
        'approval_status' => 'approved',
    ]);
    enableMenuPublication($profileA);

    $ownerB = User::factory()->create(['role_id' => $role->id]);
    $profileB = RestaurantProfile::create([
        'user_id' => $ownerB->id,
        'name' => 'Kitchen B',
        'slug' => 'kitchen-b',
        'phone' => '09222000222',
        'approval_status' => 'approved',
    ]);
    $catB = MenuCategory::create([
        'restaurant_profile_id' => $profileB->id,
        'name' => 'B Category',
    ]);

    $catAResponse = $this->actingAs($ownerA)
        ->postJson(route('restaurant.menu-categories.store'), ['name' => 'A Category'])
        ->assertCreated();

    $catAId = $catAResponse->json('data.id');

    $itemAResponse = $this->actingAs($ownerA)
        ->postJson(route('restaurant.menu-items.store'), [
            'menu_category_id' => $catAId,
            'name' => 'Signature Dish',
            'base_price' => 8000,
            'variants' => [
                ['name' => 'Regular', 'price' => 8000],
                ['name' => 'Large', 'price' => 11000],
            ],
        ])
        ->assertCreated()
        ->assertJsonCount(2, 'data.variants');

    $itemAId = $itemAResponse->json('data.id');

    // Cross-tenant attempts blocked
    $this->actingAs($ownerA)
        ->patchJson(route('restaurant.menu-categories.update', $catB->id), ['name' => 'Hacked'])
        ->assertForbidden();

    $this->actingAs($ownerA)
        ->postJson(route('restaurant.menu-items.store'), [
            'menu_category_id' => $catB->id,
            'name' => 'Cross Item',
            'base_price' => 5000,
        ])
        ->assertUnprocessable();

    $this->actingAs($ownerB)
        ->deleteJson(route('restaurant.menu-items.destroy', $itemAId))
        ->assertForbidden();
});

test('restaurant branch creation enforces active subscription limit', function () {
    $this->seed(RolePermissionSeeder::class);
    $role = Role::where('slug', 'restaurant')->firstOrFail();

    $owner = User::factory()->create(['role_id' => $role->id]);
    $profile = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Chain Kitchen',
        'slug' => 'chain-kitchen',
        'phone' => '09333000333',
        'approval_status' => 'approved',
    ]);

    // No subscription -> rejected
    $this->actingAs($owner)
        ->postJson(route('restaurant.branches.store'), [
            'name' => 'Branch One',
            'phone' => '09333000334',
            'address' => '123 Road',
            'latitude' => 16.80,
            'longitude' => 96.15,
        ])
        ->assertUnprocessable();

    $plan = SubscriptionPlan::create([
        'name' => 'Starter',
        'slug' => 'starter-test',
        'price' => 30000,
        'billing_cycle' => 'monthly',
        'max_branches' => 1,
    ]);

    RestaurantSubscription::create([
        'restaurant_profile_id' => $profile->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => 1,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    // First branch succeeds as pending/offline
    $this->actingAs($owner)
        ->postJson(route('restaurant.branches.store'), [
            'name' => 'Branch One',
            'phone' => '09333000334',
            'address' => '123 Road',
            'latitude' => 16.80,
            'longitude' => 96.15,
        ])
        ->assertCreated()
        ->assertJsonPath('data.approval_status', 'pending')
        ->assertJsonPath('data.operating_status', 'offline');

    // Second branch exceeds snapshot limit of 1 -> rejected
    $this->actingAs($owner)
        ->postJson(route('restaurant.branches.store'), [
            'name' => 'Branch Two',
            'phone' => '09333000335',
            'address' => '456 Road',
            'latitude' => 16.81,
            'longitude' => 96.16,
        ])
        ->assertUnprocessable();
});

test('admin approval endpoints update status and audit fields while blocking non-admins', function () {
    $this->seed(RolePermissionSeeder::class);

    $adminRole = Role::where('slug', 'admin')->firstOrFail();
    $customerRole = Role::where('slug', 'customer')->firstOrFail();

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $customer = User::factory()->create(['role_id' => $customerRole->id]);

    $owner = User::factory()->create();
    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'New Restaurant',
        'slug' => 'new-restaurant',
        'phone' => '09444000444',
        'approval_status' => 'pending',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'new-restaurant-main',
        'phone' => '09444000445',
        'address' => 'Main Rd',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'pending',
    ]);

    $bikerUser = User::factory()->create();
    $biker = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'pending',
    ]);

    $this->actingAs($customer)
        ->patchJson(route('admin.restaurants.approval', $restaurant), ['approval_status' => 'approved'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->patchJson(route('admin.restaurants.approval', $restaurant), ['approval_status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.approval_status', 'approved')
        ->assertJsonPath('data.approved_by', $admin->id);

    $this->actingAs($admin)
        ->patchJson(route('admin.branches.approval', $branch), ['approval_status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.approval_status', 'approved')
        ->assertJsonPath('data.approved_by', $admin->id);

    $this->actingAs($admin)
        ->patchJson(route('admin.delivery-partners.verification', $biker), ['verification_status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.verification_status', 'approved')
        ->assertJsonPath('data.verified_by', $admin->id);
});
