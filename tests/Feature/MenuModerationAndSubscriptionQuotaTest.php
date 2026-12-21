<?php

use App\Models\AddonGroup;
use App\Models\AuditLog;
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

function setupMenuPublicationContext(int $maxMenuItems = 2, bool $isLifetime = false): array
{
    test()->seed(RolePermissionSeeder::class);
    test()->seed(SubscriptionPlanSeeder::class);
    test()->seed(SiteSettingsAndPagesSeeder::class);

    $admin = User::factory()->create(['role_id' => Role::where('slug', 'admin')->value('id')]);
    $owner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $otherOwner = User::factory()->create(['role_id' => Role::where('slug', 'restaurant')->value('id')]);
    $customer = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Policy Kitchen',
        'slug' => 'policy-kitchen',
        'phone' => '09500123456',
        'approval_status' => 'approved',
    ]);

    $otherRestaurant = RestaurantProfile::create([
        'user_id' => $otherOwner->id,
        'name' => 'Other Kitchen',
        'slug' => 'other-kitchen',
        'phone' => '09500123457',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'policy-main',
        'phone' => '09500123458',
        'address' => '100 Food Street',
        'latitude' => 16.8000000,
        'longitude' => 96.1500000,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $category = MenuCategory::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Mains',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $plan = SubscriptionPlan::create([
        'name' => $isLifetime ? 'Lifetime Plan' : 'Custom Plan',
        'slug' => $isLifetime ? 'lifetime-plan' : 'custom-plan',
        'price' => 50000,
        'billing_cycle' => $isLifetime ? 'lifetime' : 'monthly',
        'is_lifetime' => $isLifetime,
        'max_branches' => 3,
        'max_menu_items' => $maxMenuItems,
        'is_active' => true,
    ]);

    $subscription = RestaurantSubscription::create([
        'restaurant_profile_id' => $restaurant->id,
        'subscription_plan_id' => $plan->id,
        'max_branches_snapshot' => $plan->max_branches,
        'max_menu_items_snapshot' => $plan->max_menu_items,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => $isLifetime ? null : now()->addMonth(),
    ]);

    $policy = PublicPage::where('slug', 'merchant-content-policy')->firstOrFail();

    MerchantPolicyAcceptance::create([
        'restaurant_profile_id' => $restaurant->id,
        'user_id' => $owner->id,
        'public_page_id' => $policy->id,
        'policy_version' => $policy->version,
        'accepted_at' => now(),
    ]);

    return compact(
        'admin',
        'owner',
        'otherOwner',
        'customer',
        'restaurant',
        'otherRestaurant',
        'branch',
        'category',
        'plan',
        'subscription',
        'policy'
    );
}

test('subscription validity enforces active, future-start, expired, cancelled, and lifetime rules', function () {
    $ctx = setupMenuPublicationContext(5);

    $item = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Mohinga Bowl',
        'base_price' => 3500,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    // Active subscription -> visible
    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(1, 'categories.0.items');

    // Future-start subscription -> hidden
    $ctx['subscription']->forceFill(['starts_at' => now()->addDay()])->save();
    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(0, 'categories');

    // Expired subscription -> hidden and submission blocked
    $ctx['subscription']->forceFill([
        'starts_at' => now()->subMonths(2),
        'ends_at' => now()->subMinute(),
    ])->save();
    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(0, 'categories');
    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Shan Noodles',
            'base_price' => 4000,
        ])
        ->assertStatus(422);

    // Cancelled subscription -> hidden
    $ctx['subscription']->forceFill([
        'status' => 'cancelled',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ])->save();
    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(0, 'categories');

    // Non-lifetime plan with null ends_at -> invalid
    $ctx['subscription']->forceFill([
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => null,
    ])->save();
    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(0, 'categories');

    // Lifetime plan with null ends_at -> valid
    $ctx['plan']->forceFill(['is_lifetime' => true, 'billing_cycle' => 'lifetime'])->save();
    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(1, 'categories.0.items');
});

test('menu quota counts pending and approved items and rejects excess submissions', function () {
    $ctx = setupMenuPublicationContext(maxMenuItems: 2);

    // Quota snapshot stays immutable even if plan limit is raised later
    $ctx['plan']->forceFill(['max_menu_items' => 50])->save();

    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Item One',
            'base_price' => 3000,
        ])
        ->assertCreated()
        ->assertJsonPath('data.moderation_status', 'pending');

    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Item Two',
            'base_price' => 4000,
        ])
        ->assertCreated();

    // Third item hits snapshot quota of 2
    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Item Three',
            'base_price' => 5000,
        ])
        ->assertStatus(422);

    // If one item is rejected, it frees a submission slot; resubmitting checks quota again
    $secondItem = MenuItem::where('name', 'Item Two')->firstOrFail();
    $this->actingAs($ctx['admin'])
        ->patchJson("/admin/menu-items/{$secondItem->id}/moderate", [
            'status' => 'rejected',
            'reason' => 'Menu photo unclear.',
        ])
        ->assertOk();

    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Replacement Item',
            'base_price' => 4500,
        ])
        ->assertCreated();

    // Now quota is full (2 pending), so resubmitting the rejected item is blocked
    $this->actingAs($ctx['owner'])
        ->postJson("/restaurant/menu-items/{$secondItem->id}/resubmit")
        ->assertStatus(422);
});

test('moderation lifecycle hides pending, rejected, and suspended items and records audit logs', function () {
    $ctx = setupMenuPublicationContext(5);

    $createRes = $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Chicken Biryani',
            'base_price' => 6500,
            // Attempted self-approval must be ignored
            'moderation_status' => 'approved',
            'reviewed_by' => $ctx['owner']->id,
        ])
        ->assertCreated();

    $itemId = $createRes->json('data.id');
    expect($createRes->json('data.moderation_status'))->toBe('pending');
    expect($createRes->json('data.reviewed_by'))->toBeNull();

    // Pending item is hidden from public menu and cart
    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(0, 'categories');

    $this->actingAs($ctx['customer'])
        ->postJson('/cart/items', [
            'restaurant_branch_id' => $ctx['branch']->id,
            'menu_item_id' => $itemId,
            'quantity' => 1,
        ])
        ->assertStatus(422);

    // Admin sees item in pending queue and approves it
    $this->actingAs($ctx['admin'])
        ->getJson('/admin/menu-items/pending')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($ctx['admin'])
        ->patchJson("/admin/menu-items/{$itemId}/moderate", ['status' => 'approved'])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', 'approved');

    // Public menu shows item without leaking moderation/policy metadata
    $menuResponse = $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(1, 'categories.0.items');

    $publicPayload = json_encode($menuResponse->json());
    expect($publicPayload)
        ->not->toContain('moderation_status')
        ->not->toContain('moderation_reason')
        ->not->toContain('reviewed_by')
        ->not->toContain('policy_version');

    // Suspending hides it again and writes AuditLog
    $this->actingAs($ctx['admin'])
        ->patchJson("/admin/menu-items/{$itemId}/moderate", [
            'status' => 'suspended',
            'reason' => 'Prohibited non-food listing.',
        ])
        ->assertOk();

    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(0, 'categories');

    expect(AuditLog::where('module', 'menu')->where('action', 'menu_item.suspended')->count())->toBe(1);
});

test('customer-visible edits return approved items to pending, while availability toggle keeps approval', function () {
    $ctx = setupMenuPublicationContext(5);

    $item = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Tea Leaf Salad',
        'base_price' => 3000,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    // Availability toggle only -> remains approved
    $this->actingAs($ctx['owner'])
        ->patchJson("/restaurant/menu-items/{$item->id}", ['is_available' => false])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', 'approved')
        ->assertJsonPath('data.is_available', false);

    // Re-enable availability -> still approved
    $this->actingAs($ctx['owner'])
        ->patchJson("/restaurant/menu-items/{$item->id}", ['is_available' => true])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', 'approved');

    // Edit customer-visible name -> returns to pending
    $this->actingAs($ctx['owner'])
        ->patchJson("/restaurant/menu-items/{$item->id}", ['name' => 'Special Tea Leaf Salad'])
        ->assertOk()
        ->assertJsonPath('data.moderation_status', 'pending');

    // Re-approve, then attach add-on group -> returns to pending
    $this->actingAs($ctx['admin'])
        ->patchJson("/admin/menu-items/{$item->id}/moderate", ['status' => 'approved'])
        ->assertOk();

    $addonGroup = AddonGroup::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'name' => 'Extra Toppings',
    ]);

    $this->actingAs($ctx['owner'])
        ->postJson("/restaurant/menu-items/{$item->id}/addon-groups/{$addonGroup->id}")
        ->assertOk();

    expect($item->refresh()->moderation_status)->toBe(MenuItem::MODERATION_PENDING);
});

test('owners cannot moderate items, modify other restaurants items, or bypass menu.moderate permission', function () {
    $ctx = setupMenuPublicationContext(5);

    $item = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Fried Rice',
        'base_price' => 4500,
    ]);

    // Owner cannot call admin moderation endpoint
    $this->actingAs($ctx['owner'])
        ->patchJson("/admin/menu-items/{$item->id}/moderate", ['status' => 'approved'])
        ->assertForbidden();

    // Other restaurant cannot modify this restaurant's item
    $this->actingAs($ctx['otherOwner'])
        ->patchJson("/restaurant/menu-items/{$item->id}", ['is_available' => false])
        ->assertForbidden();

    // Admin without menu.moderate permission is blocked
    $noModRole = Role::create(['name' => 'Junior Admin', 'slug' => 'junior_admin']);
    $noModAdmin = User::factory()->create(['role_id' => $noModRole->id]);

    $this->actingAs($noModAdmin)
        ->getJson('/admin/menu-items/pending')
        ->assertForbidden();
});

test('merchant content policy requires food-only acceptance and re-acceptance on version bump', function () {
    $ctx = setupMenuPublicationContext(5);

    // Seeded policy explicitly states food-only marketplace and prohibits drugs & weapons
    expect($ctx['policy']->content)
        ->toContain('food-only marketplace')
        ->toContain('Illegal drugs')
        ->toContain('weapons');

    $item = MenuItem::create([
        'restaurant_profile_id' => $ctx['restaurant']->id,
        'menu_category_id' => $ctx['category']->id,
        'name' => 'Pad Thai',
        'base_price' => 5500,
    ]);
    $item->forceFill(['moderation_status' => MenuItem::MODERATION_APPROVED, 'reviewed_at' => now()])->save();

    // Admin bumps policy version -> item becomes hidden and new submissions blocked until re-accepted
    $this->actingAs($ctx['admin'])
        ->patchJson("/admin/public-pages/{$ctx['policy']->id}", [
            'version' => '2.0.0',
            'content' => $ctx['policy']->content.' Updated enforcement.',
        ])
        ->assertOk();

    $this->actingAs($ctx['owner'])
        ->getJson('/restaurant/content-policy')
        ->assertOk()
        ->assertJsonPath('policy.version', '2.0.0')
        ->assertJsonPath('accepted', false);

    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(0, 'categories');

    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Green Curry',
            'base_price' => 6000,
        ])
        ->assertStatus(422);

    // Owner accepts v2.0.0 -> item is visible again and new submission succeeds
    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/content-policy/accept')
        ->assertOk()
        ->assertJsonPath('data.policy_version', '2.0.0');

    $this->getJson("/branches/{$ctx['branch']->slug}/menu")
        ->assertOk()
        ->assertJsonCount(1, 'categories.0.items');

    $this->actingAs($ctx['owner'])
        ->postJson('/restaurant/menu-items', [
            'menu_category_id' => $ctx['category']->id,
            'name' => 'Green Curry',
            'base_price' => 6000,
        ])
        ->assertCreated();
});
